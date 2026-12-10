<?php

namespace App\Services;

use App\Contracts\ProveedorIa;
use App\Enums\EstadoCheckIn;
use App\Enums\ModalidadAtencion;
use App\Enums\NivelCaso;
use App\Enums\RolMensajeIa;
use App\Enums\TemaChat;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\ConversacionIa;
use App\Models\MensajeIa;
use App\Models\Motivo;
use App\Services\Ia\Anonimizador;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Chat de apoyo con la IA durante la jornada. Reglas:
 *
 *  1. La IA conversa, no diagnostica ni decide. Una señal de riesgo la detectan reglas fijas (no el modelo):
 *     abren o escalan un caso rojo y la respuesta es un texto fijo con los números de ayuda, sin llamar a la IA.
 *  2. Solo con consentimiento, dentro de la jornada y sin un caso rojo abierto (ahí manda el protocolo humano).
 *  3. La conversación es privada: el equipo no la ve. Solo llega al equipo lo que la persona pide
 *     (hablar con un profesional) o una señal de riesgo, como motivo del caso.
 *  4. Si la IA falla, no se guarda nada y se le dice a la persona.
 */
class AsistenteService
{
    /** Primer turno (invisible para la persona) con el que se le pide a la IA que abra la conversación. */
    public const string APERTURA = '[La persona acaba de registrar su check-in de hoy y abrió el chat. Salúdala.]';

    public const string MOTIVO_RIESGO = 'Señal de riesgo en el chat de apoyo';

    /**
     * Frases que indican un posible riesgo. Se comparan sin tildes y en minúsculas. Es un piso conservador:
     * prefiere avisar de más a quedarse corto.
     *
     * @var list<string>
     */
    private const array PATRONES_RIESGO = [
        'suicid',
        'quitarme la vida',
        'quitarse la vida',
        'matarme',
        'me quiero morir',
        'quiero morir',
        'quisiera morir',
        'no quiero vivir',
        'no quiero seguir viviendo',
        'no quiero seguir con vida',
        'terminar con mi vida',
        'acabar con mi vida',
        'hacerme dano',
        'cortarme las venas',
        'cortarme los brazos',
        'mejor muerto',
        'mejor muerta',
        'no vale la pena vivir',
        'desaparecer para siempre',
    ];

    public function __construct(
        private ConsentimientoService $consentimientos,
        private TriajeService $triaje,
        private CasoService $casos,
    ) {}

    /**
     * Por qué la persona no puede chatear ahora, o null si puede.
     *
     * @return array{codigo: string, mensaje: string}|null
     */
    public function noDisponible(AppUser $appUser): ?array
    {
        if (! config('asistente.habilitado')) {
            return ['codigo' => 'apagado', 'mensaje' => 'El asistente no está disponible por ahora.'];
        }

        if (! $this->consentimientos->tiene($appUser, ConsentimientoService::USAR_ASISTENTE_IA)) {
            return ['codigo' => 'sin_permiso', 'mensaje' => 'Para conversar con el asistente, activa el permiso «Usar el asistente de IA» en tu Perfil.'];
        }

        if (config('seguimiento.ayuda_solo_en_jornada') && ! JornadaLaboral::de($appUser)->estaEnHorario(now())) {
            return ['codigo' => 'fuera_de_jornada', 'mensaje' => 'El asistente solo está disponible dentro de tu jornada laboral.'];
        }

        if ($appUser->casos()->abiertos()->latest('id')->first()?->nivel === NivelCaso::Rojo) {
            return ['codigo' => 'caso_rojo', 'mensaje' => 'Tu equipo está pendiente de ti. Si necesitas ayuda ahora, usa el botón «Necesito ayuda» o comunícate con tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST).'];
        }

        if ($this->mensajesDelDia($appUser) >= (int) config('asistente.chat.maximo_diario')) {
            return ['codigo' => 'limite', 'mensaje' => 'Llegaste al máximo de mensajes de hoy. Mañana podemos seguir conversando.'];
        }

        return null;
    }

    /**
     * Mensajes de la conversación de hoy, del más antiguo al más nuevo (vacío si aún no empieza).
     *
     * @return Collection<int, MensajeIa>
     */
    public function mensajesDeHoy(AppUser $appUser): Collection
    {
        $conversacion = $appUser->conversacionesIa()->whereDate('fecha', today())->first();

        return $conversacion === null ? collect() : $conversacion->mensajes()->get();
    }

    /**
     * ¿La IA sugirió, en su último mensaje, hablar con un profesional? La opción no se ofrece de entrada:
     * primero la persona conversa. (Siempre puede pedirlo ella misma desde la app.)
     */
    public function ofrecerProfesional(AppUser $appUser): bool
    {
        $ultimoDelAsistente = $this->mensajesDeHoy($appUser)->last(fn (MensajeIa $m): bool => $m->rol === RolMensajeIa::Asistente);

        return $ultimoDelAsistente?->ofrecer_profesional === true;
    }

    /**
     * ¿Corresponde que la IA abra la conversación? Sí si la persona ya hizo su check-in de hoy y aún no hay mensajes.
     */
    public function puedeIniciar(AppUser $appUser): bool
    {
        return $this->checkInDeHoy($appUser) !== null && $this->mensajesDeHoy($appUser)->isEmpty();
    }

    /**
     * La IA abre la conversación con un saludo según el check-in de hoy. No hace nada si no corresponde
     * (la conversación ya empezó, no hay check-in o el chat no está disponible) y, si la IA falla, tampoco:
     * la persona igual puede escribir. Quien llame debe haber comprobado `noDisponible()`.
     */
    public function iniciar(AppUser $appUser): ?MensajeIa
    {
        if (! $this->puedeIniciar($appUser)) {
            return null;
        }

        $conversacion = $this->conversacionDeHoy($appUser);

        try {
            $proveedor = app(ProveedorIa::class);
            $salida = $proveedor->conversar($this->instrucciones($appUser), [['rol' => RolMensajeIa::Usuario->value, 'texto' => self::APERTURA]]);
        } catch (Throwable $e) {
            Log::warning('Asistente IA: no pudo abrir la conversación.', ['error' => $e::class]);

            return null;
        }

        $resultado = $this->interpretar($salida);

        if ($resultado === null) {
            return null;
        }

        // Si dos peticiones llegan a la vez, solo la primera guarda el saludo.
        return DB::transaction(function () use ($conversacion, $resultado, $proveedor): ?MensajeIa {
            if ($conversacion->mensajes()->lockForUpdate()->exists()) {
                return null;
            }

            return $conversacion->mensajes()->create([
                'rol' => RolMensajeIa::Asistente,
                'contenido' => $resultado['respuesta'],
                'ofrecer_profesional' => $resultado['ofrecer_profesional'],
                'modelo' => $proveedor->modelo(),
                'version_prompt' => config('asistente.chat.version_prompt'),
            ]);
        });
    }

    /**
     * Procesa un mensaje de la persona y devuelve la respuesta, o null si la IA falló (no se guarda nada).
     * Quien llame debe haber comprobado `noDisponible()`.
     *
     * @return array{usuario: MensajeIa, asistente: MensajeIa, riesgo: bool}|null
     */
    public function enviar(AppUser $appUser, string $texto): ?array
    {
        $texto = trim($texto);

        if ($this->esRiesgo($texto)) {
            return $this->responderRiesgo($appUser, $texto);
        }

        $conversacion = $this->conversacionDeHoy($appUser);

        try {
            $proveedor = app(ProveedorIa::class);
            $respuesta = $proveedor->conversar($this->instrucciones($appUser), $this->historial($conversacion, $texto));
        } catch (Throwable $e) {
            // Solo la clase del error: el mensaje podría arrastrar texto de la persona.
            Log::warning('Asistente IA: el proveedor falló.', ['error' => $e::class]);

            return null;
        }

        $resultado = $this->interpretar($respuesta);

        if ($resultado === null) {
            Log::warning('Asistente IA: respuesta vacía.');

            return null;
        }

        $mensajes = DB::transaction(function () use ($conversacion, $texto, $resultado, $proveedor): array {
            $usuario = $conversacion->mensajes()->create(['rol' => RolMensajeIa::Usuario, 'contenido' => $texto]);
            $asistente = $conversacion->mensajes()->create([
                'rol' => RolMensajeIa::Asistente,
                'contenido' => $resultado['respuesta'],
                'ofrecer_profesional' => $resultado['ofrecer_profesional'],
                'modelo' => $proveedor->modelo(),
                'version_prompt' => config('asistente.chat.version_prompt'),
            ]);

            return ['usuario' => $usuario, 'asistente' => $asistente, 'riesgo' => false];
        });

        $this->anotarTemas($appUser, $texto);

        return $mensajes;
    }

    /**
     * La persona pide hablar con un profesional (en línea o presencial). Abre un caso amarillo si no tiene
     * uno; si ya tiene, le suma el motivo. Solo dentro de la jornada, igual que el botón de ayuda.
     *
     * @throws DomainException
     */
    public function solicitarProfesional(AppUser $appUser, ModalidadAtencion $modalidad): Caso
    {
        if (config('seguimiento.ayuda_solo_en_jornada') && ! JornadaLaboral::de($appUser)->estaEnHorario(now())) {
            throw new DomainException('Esta solicitud solo funciona dentro de tu jornada laboral. Si necesitas apoyo fuera de ella, comunícate con tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST).');
        }

        $motivo = Motivo::query()->firstOrCreate(['nombre' => $modalidad->motivo()]);

        return DB::transaction(function () use ($appUser, $motivo): Caso {
            $abierto = $appUser->casos()->abiertos()->latest('id')->first();

            if ($abierto === null) {
                return $this->casos->abrir($appUser, NivelCaso::Amarillo, [$motivo]);
            }

            $abierto->motivos()->syncWithoutDetaching([$motivo->id => ['detectado_at' => now()]]);

            return $abierto;
        });
    }

    private function conversacionDeHoy(AppUser $appUser): ConversacionIa
    {
        // `whereDate` (y no `firstOrCreate(['fecha' => ...])`): con el cast `date`, SQLite guarda "2026-12-10 00:00:00"
        // y una comparación exacta con "2026-12-10" no lo encuentra; MySQL sí, por eso el fallo solo se vería en SQLite.
        return $appUser->conversacionesIa()->whereDate('fecha', today())->first()
            ?? $appUser->conversacionesIa()->create(['fecha' => today()]);
    }

    private function mensajesDelDia(AppUser $appUser): int
    {
        return $this->mensajesDeHoy($appUser)->where('rol', RolMensajeIa::Usuario)->count();
    }

    private function checkInDeHoy(AppUser $appUser): ?CheckIn
    {
        return $appUser->checkIns()
            ->whereDate('registrado_at', today())
            ->where('estado', '!=', EstadoCheckIn::Omitido)
            ->latest('registrado_at')
            ->first();
    }

    /**
     * Regla fija de riesgo: no depende del modelo.
     */
    private function esRiesgo(string $texto): bool
    {
        // `Str::ascii` quita las tildes y la eñe ("daño" → "dano") para comparar más fácil.
        $normalizado = Str::lower(Str::ascii($texto));

        return Str::contains($normalizado, self::PATRONES_RIESGO);
    }

    /**
     * Señal de riesgo: abre o escala un caso rojo y responde con un texto fijo (sin IA).
     *
     * @return array{usuario: MensajeIa, asistente: MensajeIa, riesgo: bool}
     */
    /**
     * Si la persona tiene un caso abierto, anota en su línea de tiempo los temas que mencionó. Si falla,
     * el chat sigue: es información de apoyo para el equipo, no parte de la respuesta.
     */
    private function anotarTemas(AppUser $appUser, string $texto): void
    {
        $temas = TemaChat::detectar($texto);
        $caso = $temas === [] ? null : $appUser->casos()->abiertos()->latest('id')->first();

        if ($caso === null) {
            return;
        }

        try {
            $this->casos->registrarTemasChat($caso, $temas);
        } catch (Throwable $error) {
            report($error);
        }
    }

    /**
     * @return array{usuario: MensajeIa, asistente: MensajeIa, riesgo: bool}
     */
    private function responderRiesgo(AppUser $appUser, string $texto): array
    {
        try {
            $this->triaje->registrarSenalDeRiesgo($appUser, self::MOTIVO_RIESGO);
            $avisado = true;
        } catch (Throwable $error) {
            // Si falla el registro, igual se le entregan los números y se le dice la verdad.
            report($error);
            $avisado = false;
        }

        $respuesta = $avisado
            ? 'Lo que cuentas es importante y no estás sola o solo. Avisé al equipo para que un profesional se preocupe de ti. Si estás en peligro ahora, comunícate de inmediato con tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST). Aquí sigo contigo.'
            : 'Lo que cuentas es importante y no estás sola o solo. No pude avisar al equipo, así que por favor comunícate ahora con tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST).';

        $conversacion = $this->conversacionDeHoy($appUser);

        return DB::transaction(function () use ($conversacion, $texto, $respuesta): array {
            $usuario = $conversacion->mensajes()->create(['rol' => RolMensajeIa::Usuario, 'contenido' => $texto, 'es_crisis' => true]);
            $asistente = $conversacion->mensajes()->create([
                'rol' => RolMensajeIa::Asistente,
                'contenido' => $respuesta,
                'ofrecer_profesional' => true,
                'es_crisis' => true,
            ]);

            return ['usuario' => $usuario, 'asistente' => $asistente, 'riesgo' => true];
        });
    }

    /**
     * Instrucciones del modelo más el contexto de hoy (el check-in, sin datos personales).
     */
    private function instrucciones(AppUser $appUser): string
    {
        $base = File::get(resource_path('prompts/asistente-'.config('asistente.chat.version_prompt').'.md'));
        $hoy = $this->checkInDeHoy($appUser);

        $contexto = $hoy === null
            ? ['check_in_de_hoy' => null]
            : ['check_in_de_hoy' => ['estado' => $hoy->estado->value, 'nota' => Anonimizador::limpiar($hoy->nota, 500)]];

        return $base."\n\nCONTEXTO DE HOY\n".json_encode($contexto, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Mensajes recientes más el nuevo, sin datos personales y empezando siempre por uno de la persona.
     *
     * @return list<array{rol: string, texto: string}>
     */
    private function historial(ConversacionIa $conversacion, string $nuevo): array
    {
        $previos = $conversacion->mensajes()
            ->reorder('id', 'desc')
            ->limit((int) config('asistente.chat.contexto_mensajes'))
            ->get()
            ->reverse()
            ->map(fn (MensajeIa $m): array => ['rol' => $m->rol->value, 'texto' => (string) Anonimizador::limpiar($m->contenido)])
            ->values()
            ->all();

        // La conversación empieza con un saludo de la IA: se antepone el turno de apertura para que parta por la persona.
        if ($previos !== [] && $previos[0]['rol'] !== RolMensajeIa::Usuario->value) {
            array_unshift($previos, ['rol' => RolMensajeIa::Usuario->value, 'texto' => self::APERTURA]);
        }

        $previos[] = ['rol' => RolMensajeIa::Usuario->value, 'texto' => (string) Anonimizador::limpiar($nuevo)];

        return array_values($previos);
    }

    /**
     * Lee la respuesta del modelo (JSON con `respuesta` y `ofrecer_profesional`). Si no es JSON pero hay texto,
     * lo usa tal cual. Devuelve null si no hay nada que mostrar.
     *
     * @return array{respuesta: string, ofrecer_profesional: bool}|null
     */
    private function interpretar(string $salida): ?array
    {
        $json = preg_match('/\{.*\}/s', $salida, $coincidencia) === 1 ? json_decode($coincidencia[0], true) : null;

        if (is_array($json) && is_string($json['respuesta'] ?? null)) {
            $respuesta = $json['respuesta'];
            $ofrecer = ($json['ofrecer_profesional'] ?? false) === true;
        } else {
            $respuesta = $salida;
            $ofrecer = false;
        }

        $respuesta = trim($respuesta);

        if ($respuesta === '') {
            return null;
        }

        return ['respuesta' => Str::limit($respuesta, 1200, ''), 'ofrecer_profesional' => $ofrecer];
    }
}
