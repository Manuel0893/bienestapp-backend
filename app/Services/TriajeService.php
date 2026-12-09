<?php

namespace App\Services;

use App\Enums\EstadoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\Motivo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Motor de triaje por reglas: mira los check-ins recientes y decide si abrir un caso
 * amarillo o rojo. El nivel verde no genera caso.
 *
 * Amarillo: N días con respuesta negativa («mal») dentro de una ventana de días, no necesariamente seguidos
 * (por defecto 3 días en los últimos 7; se cambia en `config/seguimiento.php` o con TRIAJE_AMARILLO_* en el .env).
 * Además, opcionalmente, N «mal» seguidos (`amarillo_dias_seguidos`, desactivado por defecto).
 * Rojo: 5 «mal» seguidos.
 *
 * IMPORTANTE: los umbrales de abajo son PROVISIONALES. Deben definirse con el equipo psicológico
 * antes del piloto. Basta con cambiar estas constantes.
 */
class TriajeService
{
    /** Check-ins "mal" seguidos que abren un caso rojo. */
    public const int SEGUIDOS_PARA_ROJO = 5;

    /** Check-ins omitidos seguidos que abren un caso amarillo. */
    public const int OMITIDOS_PARA_AMARILLO = 3;

    // Nombres de los motivos del catálogo (ver CatalogosSeeder).
    public const string MOTIVO_TENDENCIA = 'Tendencia de ánimo';

    public const string MOTIVO_OMITIDOS = 'Check-ins omitidos';

    public const string MOTIVO_SOLICITUD = 'Solicitud directa del usuario';

    // Una constante puede contener casos de enum. `private const array` = lista de solo lectura.
    // Para el caso rojo cuenta «mal» y también «mal emocional» de registros anteriores.
    private const array ESTADOS_PARA_ROJO = [
        EstadoCheckIn::Mal,
        EstadoCheckIn::MalEmocional,
    ];

    public function __construct(private CasoService $casos) {}

    /**
     * Evalúa los check-ins recientes del usuario. Devuelve el caso abierto o escalado,
     * o null si no hay señal de alerta.
     */
    public function evaluar(AppUser $appUser): ?Caso
    {
        $consulta = $appUser->checkIns()->vigentes();

        // Solo cuentan los check-ins posteriores al último caso cerrado: así un caso recién
        // cerrado no se reabre de inmediato con los mismos datos.
        $ultimoCierre = $appUser->casos()->whereNotNull('cerrado_at')->max('cerrado_at');
        if ($ultimoCierre !== null) {
            $consulta->where('registrado_at', '>', $ultimoCierre);
        }

        $recientes = $consulta
            ->latest('registrado_at')
            ->latest('id')
            ->limit(max(self::SEGUIDOS_PARA_ROJO, $this->diasSeguidosParaAmarillo()))
            ->get();

        $senal = $this->detectarSenal($recientes, $this->diasNegativosEnVentana($consulta));

        if ($senal === null) {
            return null;
        }

        // Desestructuración de array: `[a, b] = [...]` es igual que `const [a, b] = ...` en TS.
        [$nivel, $motivo] = $senal;

        return $this->abrirOEscalar($appUser, $nivel, $motivo);
    }

    /**
     * Botón de ayuda: siempre es rojo.
     */
    public function solicitarAyuda(AppUser $appUser): Caso
    {
        return $this->abrirOEscalar($appUser, NivelCaso::Rojo, self::MOTIVO_SOLICITUD);
    }

    /**
     * Una señal de riesgo detectada fuera del check-in (p. ej. en el chat de apoyo): siempre es rojo
     * y queda anotada con el motivo indicado.
     */
    public function registrarSenalDeRiesgo(AppUser $appUser, string $motivo): Caso
    {
        return $this->abrirOEscalar($appUser, NivelCaso::Rojo, $motivo);
    }

    /**
     * Días «mal» seguidos que abren un amarillo (0 = esa regla está desactivada).
     */
    private function diasSeguidosParaAmarillo(): int
    {
        return max(0, (int) config('seguimiento.triaje.amarillo_dias_seguidos'));
    }

    /**
     * Cuenta los días distintos con una respuesta negativa dentro de la ventana configurada (hoy incluido).
     * Recibe la consulta ya filtrada (vigentes y posteriores al último cierre) y la copia con `clone`.
     *
     * @param  HasMany<CheckIn, AppUser>  $consulta
     */
    private function diasNegativosEnVentana(HasMany $consulta): int
    {
        $ventana = max(1, (int) config('seguimiento.triaje.amarillo_ventana_dias'));

        return (clone $consulta)
            ->where('registrado_at', '>=', today()->subDays($ventana - 1))
            ->get()
            ->filter(fn (CheckIn $c): bool => $c->estado->esNegativo())
            // `unique()` deja un solo registro por fecha: así dos respuestas el mismo día cuentan como un día.
            ->unique(fn (CheckIn $c): string => $c->registrado_at->toDateString())
            ->count();
    }

    /**
     * @param  Collection<int, CheckIn>  $recientes  Del más nuevo al más antiguo.
     * @param  int  $diasNegativos  Días con respuesta negativa dentro de la ventana del amarillo.
     * @return array{0: NivelCaso, 1: string}|null
     */
    private function detectarSenal(Collection $recientes, int $diasNegativos): ?array
    {
        $ultimosRojo = $recientes->take(self::SEGUIDOS_PARA_ROJO);
        if ($ultimosRojo->count() === self::SEGUIDOS_PARA_ROJO
            && $ultimosRojo->every(fn (CheckIn $c): bool => in_array($c->estado, self::ESTADOS_PARA_ROJO, true))) {
            return [NivelCaso::Rojo, self::MOTIVO_TENDENCIA];
        }

        // Opcional: N días «mal» SEGUIDOS (0 = desactivado). Se evalúa además de la regla de días dentro de la ventana.
        $seguidos = $this->diasSeguidosParaAmarillo();
        if ($seguidos > 0) {
            $ultimosSeguidos = $recientes->take($seguidos);
            if ($ultimosSeguidos->count() === $seguidos
                && $ultimosSeguidos->every(fn (CheckIn $c): bool => $c->estado->esNegativo())) {
                return [NivelCaso::Amarillo, self::MOTIVO_TENDENCIA];
            }
        }

        if ($diasNegativos >= max(1, (int) config('seguimiento.triaje.amarillo_dias_mal'))) {
            return [NivelCaso::Amarillo, self::MOTIVO_TENDENCIA];
        }

        $ultimosOmitidos = $recientes->take(self::OMITIDOS_PARA_AMARILLO);
        if ($ultimosOmitidos->count() === self::OMITIDOS_PARA_AMARILLO
            && $ultimosOmitidos->every(fn (CheckIn $c): bool => $c->estado === EstadoCheckIn::Omitido)) {
            return [NivelCaso::Amarillo, self::MOTIVO_OMITIDOS];
        }

        return null;
    }

    /**
     * Si el usuario no tiene un caso abierto, lo abre. Si ya tiene uno, no lo duplica:
     * le suma el motivo y, si la señal es roja y el caso era amarillo, lo escala.
     */
    private function abrirOEscalar(AppUser $appUser, NivelCaso $nivel, string $nombreMotivo): Caso
    {
        $motivo = Motivo::query()->firstOrCreate(['nombre' => $nombreMotivo]);
        $abierto = $appUser->casos()->abiertos()->latest('id')->first();

        if ($abierto === null) {
            return $this->casos->abrir($appUser, $nivel, [$motivo]);
        }

        // syncWithoutDetaching agrega el motivo si no estaba y conserva los demás.
        $abierto->motivos()->syncWithoutDetaching([$motivo->id => ['detectado_at' => now()]]);

        if ($nivel === NivelCaso::Rojo && $abierto->nivel === NivelCaso::Amarillo) {
            return $this->casos->reclasificar($abierto, null, $nivel, "Escalado automático: {$nombreMotivo}");
        }

        return $abierto;
    }
}
