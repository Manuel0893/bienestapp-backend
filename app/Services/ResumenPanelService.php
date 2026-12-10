<?php

namespace App\Services;

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Enums\RolTurno;
use App\Models\Caso;
use App\Models\Profesional;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cifras que muestra el dashboard del panel: carga del profesional, casos por atender y guardia.
 * Solo cuenta casos que el profesional puede ver (sin asignar o suyos), igual que la bandeja.
 */
class ResumenPanelService
{
    /** Cuántos casos se listan en cada bloque del dashboard. */
    public const LIMITE_LISTADO = 5;

    public function __construct(private ProfesionalService $profesionales) {}

    /**
     * Totales del dashboard para un profesional.
     *
     * @return array{
     *     sin_asignar: array{total: int, rojos: int, criticos: int},
     *     mis_casos: array{total: int, rojos: int, limite: int, con_cupo: bool, requieren_accion: int},
     *     guardia: array{mi_rol: string|null, profesionales: list<array{nombre: string, rol: string, soy_yo: bool}>}
     * }
     */
    public function resumen(User $user, Profesional $profesional): array
    {
        $sinAsignar = $this->sinAsignar();
        $mios = $this->misCasos($user);
        $guardia = $this->guardia($user);

        return [
            'sin_asignar' => [
                'total' => (clone $sinAsignar)->count(),
                'rojos' => (clone $sinAsignar)->where('nivel', NivelCaso::Rojo)->count(),
                'criticos' => (clone $sinAsignar)->with('appUser')->get()->filter(fn (Caso $caso): bool => $this->esEsperaCritica($caso))->count(),
            ],
            'mis_casos' => [
                'total' => (clone $mios)->count(),
                'rojos' => (clone $mios)->where('nivel', NivelCaso::Rojo)->count(),
                'limite' => $profesional->limite_casos,
                'con_cupo' => $this->profesionales->tieneCupo($user),
                'requieren_accion' => $this->requierenAccion($user)->count(),
            ],
            'guardia' => [
                'mi_rol' => collect($guardia)->firstWhere('soy_yo', true)['rol'] ?? null,
                'profesionales' => $guardia,
            ],
        ];
    }

    /**
     * Casos sin asignar que esperan ser tomados: rojos primero y, a igualdad, los más antiguos.
     *
     * @return Collection<int, Caso>
     */
    public function porAtender(): Collection
    {
        return $this->sinAsignar()
            ->with(['appUser.comuna', 'motivos'])
            ->enOrdenDeBandeja()
            ->limit(self::LIMITE_LISTADO)
            ->get();
    }

    /**
     * Casos abiertos del profesional, los rojos y más antiguos primero.
     *
     * @return Collection<int, Caso>
     */
    public function misCasosRecientes(User $user): Collection
    {
        return $this->misCasos($user)
            ->with(['appUser.comuna', 'profesional'])
            ->enOrdenDeBandeja()
            ->limit(self::LIMITE_LISTADO)
            ->get();
    }

    /**
     * Indica si un caso sin asignar lleva esperando más de lo tolerable para su nivel
     * (umbrales en `config/panel.php`). Un caso ya asignado no es crítico.
     */
    public function esEsperaCritica(Caso $caso): bool
    {
        if ($caso->asignado_a !== null) {
            return false;
        }

        $minutos = config('panel.espera_critica_minutos.'.$caso->nivel->value);

        // Solo cuentan los minutos de la jornada de la persona: una noche o un fin de semana no vuelven
        // crítico un caso (lo que ocurre fuera de la jornada queda fuera del seguimiento).
        return JornadaLaboral::de($caso->appUser)->minutosLaboralesEntre($caso->created_at, now()) >= $minutos;
    }

    /**
     * Casos del profesional sin actividad (eventos ni notas) durante más de `panel.dias_sin_actividad` jornadas laborales,
     * del más abandonado al menos. Cada elemento es el caso con `ultima_actividad` (Carbon) agregada.
     *
     * @return Collection<int, Caso>
     */
    public function requierenAccion(User $user): Collection
    {
        $dias = config('panel.dias_sin_actividad');

        return $this->misCasos($user)
            // Los casos "nuevos" ya asignados no existen (tomar los pasa a en contacto), pero se excluyen por claridad.
            ->where('estado', '!=', EstadoCaso::Nuevo)
            // `withMax` agrega la columna `eventos_max_created_at` sin cargar los eventos.
            ->withMax('eventos', 'created_at')
            ->withMax('notas', 'created_at')
            ->with(['appUser.comuna', 'profesional'])
            ->get()
            ->each(function (Caso $caso): void {
                $fechas = array_filter([$caso->eventos_max_created_at, $caso->notas_max_created_at, $caso->created_at]);
                $caso->setAttribute('ultima_actividad', Carbon::parse(collect($fechas)->map(fn ($f): string => (string) Carbon::parse($f))->max()));
            })
            // "Días sin actividad" se mide en jornadas laborales de la persona, no en días de calendario.
            ->filter(function (Caso $caso) use ($dias): bool {
                $jornada = JornadaLaboral::de($caso->appUser);

                return $jornada->minutosLaboralesEntre($caso->ultima_actividad, now()) >= $dias * $jornada->minutosPorDia();
            })
            ->sortBy('ultima_actividad')
            ->take(self::LIMITE_LISTADO)
            ->values();
    }

    /**
     * @return Builder<Caso>
     */
    private function sinAsignar(): Builder
    {
        return Caso::query()->abiertos()->whereNull('asignado_a');
    }

    /**
     * @return Builder<Caso>
     */
    private function misCasos(User $user): Builder
    {
        return Caso::query()->abiertos()->where('asignado_a', $user->id);
    }

    /**
     * Profesionales de guardia ahora (titulares y respaldo).
     *
     * @return list<array{nombre: string, rol: string, soy_yo: bool}>
     */
    private function guardia(User $user): array
    {
        $guardia = [];

        foreach ([RolTurno::Titular, RolTurno::Respaldo] as $rol) {
            foreach ($this->profesionales->enGuardia($rol)->load('user') as $profesional) {
                $guardia[] = [
                    'nombre' => $profesional->user->name,
                    'rol' => $rol->etiqueta(),
                    'soy_yo' => $profesional->user_id === $user->id,
                ];
            }
        }

        return $guardia;
    }
}
