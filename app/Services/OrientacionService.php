<?php

namespace App\Services;

use App\Contracts\ProveedorIa;
use App\Enums\EstadoCheckIn;
use App\Enums\EstadoRevisionOrientacion;
use App\Enums\NivelCaso;
use App\Enums\NivelOrientacion;
use App\Models\CheckIn;
use App\Models\Motivo;
use App\Models\OrientacionIa;
use App\Models\User;
use App\Services\Ia\Anonimizador;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Orientación de apoyo con IA: a partir de un check-in, la IA entrega al profesional información clave
 * (resumen, señales y un nivel sugerido). NO diagnostica. Reglas:
 *
 *  1. El triaje por reglas es el piso: la IA puede subir un nivel (solo hasta amarillo, abriendo un caso
 *     para que lo revise un profesional) pero nunca bajarlo ni cerrar casos.
 *  2. Todo lo que la IA entrega queda como "pendiente" hasta que el profesional asignado lo confirma o descarta.
 *  3. Sin consentimiento de la persona, en casos rojos o si la IA falla, no se hace nada y el check-in sigue igual.
 */
class OrientacionService
{
    public const string MOTIVO_IA = 'Señal de la IA';

    public function __construct(private ConsentimientoService $consentimientos, private CasoService $casos) {}

    /**
     * Genera y guarda la orientación de un check-in. Devuelve null si no corresponde, si la IA falla
     * o si no hay nada que mostrar (verde sin caso).
     */
    public function generarPara(CheckIn $checkIn): ?OrientacionIa
    {
        if (! config('asistente.habilitado') || ! $this->corresponde($checkIn)) {
            return null;
        }

        try {
            // El proveedor se pide aquí (no en el constructor) para que revisar una orientación no dependa de él.
            $proveedor = app(ProveedorIa::class);
            $respuesta = $proveedor->generar($this->instrucciones(), $this->entrada($checkIn));
        } catch (Throwable $e) {
            // Solo la clase del error: el mensaje podría arrastrar texto de la persona.
            Log::warning('Orientación IA: el proveedor falló.', ['error' => $e::class]);

            return null;
        }

        $resultado = $this->interpretar($respuesta);

        if ($resultado === null) {
            Log::warning('Orientación IA: respuesta con formato inválido.');

            return null;
        }

        return $this->guardar($checkIn, $proveedor->modelo(), $resultado);
    }

    /**
     * El profesional asignado confirma o descarta la orientación (no se puede cambiar después).
     *
     * @throws DomainException
     */
    public function revisar(OrientacionIa $orientacion, User $profesional, EstadoRevisionOrientacion $decision): OrientacionIa
    {
        if ($decision === EstadoRevisionOrientacion::Pendiente) {
            throw new DomainException('La revisión debe confirmar o descartar la orientación.');
        }

        if ($orientacion->estado_revision !== EstadoRevisionOrientacion::Pendiente) {
            throw new DomainException('Esta orientación ya fue revisada.');
        }

        $orientacion->update([
            'estado_revision' => $decision,
            'revisada_por' => $profesional->id,
            'revisada_at' => now(),
        ]);

        return $orientacion;
    }

    /**
     * Solo se consulta a la IA con consentimiento, si hay algo que analizar y si el caso no es rojo
     * (los casos rojos siguen el protocolo humano, sin IA).
     */
    private function corresponde(CheckIn $checkIn): bool
    {
        if ($checkIn->estado === EstadoCheckIn::Omitido) {
            return false;
        }

        // Un "bien" sin nota no trae nada que analizar: se ahorra la llamada.
        if ($checkIn->estado === EstadoCheckIn::Bien && blank($checkIn->nota)) {
            return false;
        }

        $appUser = $checkIn->appUser;

        if (! $this->consentimientos->tiene($appUser, ConsentimientoService::USAR_ASISTENTE_IA)) {
            return false;
        }

        return $appUser->casos()->abiertos()->latest('id')->first()?->nivel !== NivelCaso::Rojo;
    }

    /**
     * Crea la orientación aplicando el piso: sin caso abierto y con señal, abre uno amarillo;
     * con caso abierto, solo lo anota. Nunca baja ni cierra.
     *
     * @param  array{nivel: NivelOrientacion, resumen: string, senales: array<int, string>}  $resultado
     */
    private function guardar(CheckIn $checkIn, string $modelo, array $resultado): ?OrientacionIa
    {
        return DB::transaction(function () use ($checkIn, $modelo, $resultado): ?OrientacionIa {
            $appUser = $checkIn->appUser;
            $nivel = $resultado['nivel'];
            $caso = $appUser->casos()->abiertos()->latest('id')->first();
            $base = NivelOrientacion::desdeCaso($caso?->nivel);
            $motivo = fn (): Motivo => Motivo::query()->firstOrCreate(['nombre' => self::MOTIVO_IA]);

            if ($caso === null) {
                // Verde sin caso: no hay a quién mostrárselo, no se guarda nada.
                if ($nivel === NivelOrientacion::Verde) {
                    return null;
                }

                // Aunque la IA sugiera rojo, solo se abre amarillo: subir a rojo lo decide un profesional.
                $caso = $this->casos->abrir($appUser, NivelCaso::Amarillo, [$motivo()]);
            } elseif ($nivel->peso() > $base->peso()) {
                $caso->motivos()->syncWithoutDetaching([$motivo()->id => ['detectado_at' => now()]]);
            }

            return OrientacionIa::query()->create([
                'caso_id' => $caso->id,
                'check_in_id' => $checkIn->id,
                'nivel_sugerido' => $nivel,
                'resumen' => $resultado['resumen'],
                'senales' => $resultado['senales'],
                'modelo' => $modelo,
                'version_prompt' => config('asistente.version_prompt'),
                'estado_revision' => EstadoRevisionOrientacion::Pendiente,
            ]);
        });
    }

    private function instrucciones(): string
    {
        return File::get(resource_path('prompts/orientacion-'.config('asistente.version_prompt').'.md'));
    }

    /**
     * Lo único que ve el modelo: el check-in y los estados anteriores. Nunca nombre, RUT, teléfono ni alias.
     */
    private function entrada(CheckIn $checkIn): string
    {
        $previos = $checkIn->appUser->checkIns()
            ->where('id', '!=', $checkIn->id)
            ->latest('registrado_at')
            ->latest('id')
            ->limit((int) config('asistente.check_ins_previos'))
            ->get()
            ->map(fn (CheckIn $previo): array => [
                'hace_dias' => (int) abs($checkIn->registrado_at->startOfDay()->diffInDays($previo->registrado_at->startOfDay())),
                'estado' => $previo->estado->value,
            ])
            ->all();

        return json_encode([
            'check_in_actual' => [
                'estado' => $checkIn->estado->value,
                'nota' => Anonimizador::limpiar($checkIn->nota),
            ],
            'ultimos_check_ins' => $previos,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Valida la respuesta del modelo (JSON con nivel, resumen y señales). Devuelve null si no sirve.
     *
     * @return array{nivel: NivelOrientacion, resumen: string, senales: array<int, string>}|null
     */
    private function interpretar(string $respuesta): ?array
    {
        // Si el modelo envolvió el JSON en un bloque de código o texto, se toma desde la primera "{" hasta la última "}".
        if (preg_match('/\{.*\}/s', $respuesta, $coincidencia) === 1) {
            $respuesta = $coincidencia[0];
        }

        $datos = json_decode($respuesta, true);

        if (! is_array($datos)) {
            return null;
        }

        $nivel = NivelOrientacion::tryFrom((string) ($datos['nivel_sugerido'] ?? ''));
        $resumen = $datos['resumen'] ?? null;

        if ($nivel === null || ! is_string($resumen) || trim($resumen) === '') {
            return null;
        }

        $senales = collect(is_array($datos['senales'] ?? null) ? $datos['senales'] : [])
            ->filter(fn ($senal): bool => is_string($senal) && trim($senal) !== '')
            ->map(fn (string $senal): string => Str::limit(trim($senal), 200))
            ->take(5)
            ->values()
            ->all();

        return ['nivel' => $nivel, 'resumen' => Str::limit(trim($resumen), 600), 'senales' => $senales];
    }
}
