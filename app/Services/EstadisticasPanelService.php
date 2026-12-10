<?php

namespace App\Services;

use App\Enums\NivelCaso;
use App\Enums\RolTurno;
use App\Enums\TipoEventoCaso;
use App\Models\Caso;
use App\Models\Profesional;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Vista de supervisor: carga de cada profesional y estadísticas agregadas de los casos.
 * Son cifras del equipo, sin datos de personas (ni siquiera alias).
 */
class EstadisticasPanelService
{
    public function __construct(private ProfesionalService $profesionales) {}

    /**
     * Cada profesional con sus casos abiertos frente a su límite y su rol de guardia actual,
     * de la mayor carga a la menor.
     *
     * @return array<int, array{nombre: string, abiertos: int, rojos: int, limite: int, en_guardia: string|null}>
     */
    public function equipo(): array
    {
        // Una sola consulta agrupada por profesional (`asignado_a` es el id del User).
        $cargas = Caso::query()
            ->abiertos()
            ->whereNotNull('asignado_a')
            ->selectRaw('asignado_a, count(*) as abiertos, sum(case when nivel = ? then 1 else 0 end) as rojos', [NivelCaso::Rojo->value])
            ->groupBy('asignado_a')
            ->get()
            ->keyBy('asignado_a');

        $guardia = [];
        foreach ([RolTurno::Respaldo, RolTurno::Titular] as $rol) {
            foreach ($this->profesionales->enGuardia($rol) as $profesional) {
                // El titular se procesa al final y pisa al respaldo si alguien tuviera ambos roles.
                $guardia[$profesional->id] = $rol->etiqueta();
            }
        }

        return Profesional::query()
            ->with('user')
            ->get()
            ->map(fn (Profesional $profesional): array => [
                'nombre' => $profesional->user->name,
                'abiertos' => (int) ($cargas[$profesional->user_id]->abiertos ?? 0),
                'rojos' => (int) ($cargas[$profesional->user_id]->rojos ?? 0),
                'limite' => $profesional->limite_casos,
                'en_guardia' => $guardia[$profesional->id] ?? null,
            ])
            ->sortByDesc(fn (array $fila): float => $fila['limite'] > 0 ? $fila['abiertos'] / $fila['limite'] : 0)
            ->values()
            ->all();
    }

    /**
     * Estadísticas de los casos: nuevos por semana y nivel, tiempo hasta el primer contacto,
     * derivaciones por destino y cierres. Usa la ventana de `config/panel.php`.
     *
     * @return array{
     *     dias: int,
     *     abiertos: int,
     *     nuevos: int,
     *     cerrados: int,
     *     semanas: array<int, array{inicio: string, amarillo: int, rojo: int}>,
     *     primer_contacto_minutos: array{rojo: int|null, amarillo: int|null},
     *     derivaciones: array<int, array{destino: string, total: int}>
     * }
     */
    public function estadisticas(): array
    {
        $dias = config('panel.estadisticas_dias');
        $desde = now()->subDays($dias);

        return [
            'dias' => $dias,
            'abiertos' => Caso::query()->abiertos()->count(),
            'nuevos' => Caso::query()->where('created_at', '>=', $desde)->count(),
            'cerrados' => Caso::query()->where('cerrado_at', '>=', $desde)->count(),
            'semanas' => $this->casosPorSemana(),
            'primer_contacto_minutos' => $this->primerContacto($desde),
            'derivaciones' => $this->derivaciones($desde),
        ];
    }

    /**
     * Casos creados en cada una de las últimas semanas (lunes a domingo), incluidas las vacías.
     *
     * @return array<int, array{inicio: string, amarillo: int, rojo: int}>
     */
    private function casosPorSemana(): array
    {
        $semanas = (int) config('panel.estadisticas_semanas');
        $primera = now()->startOfWeek()->subWeeks($semanas - 1);

        $casos = Caso::query()->where('created_at', '>=', $primera)->get(['nivel', 'created_at']);

        return collect(range(0, $semanas - 1))->map(function (int $indice) use ($primera, $casos): array {
            $inicio = $primera->copy()->addWeeks($indice);
            $enSemana = $casos->filter(fn (Caso $caso): bool => $caso->created_at->gte($inicio) && $caso->created_at->lt($inicio->copy()->addWeek()));

            return [
                'inicio' => $inicio->toDateString(),
                'amarillo' => $enSemana->where('nivel', NivelCaso::Amarillo)->count(),
                'rojo' => $enSemana->where('nivel', NivelCaso::Rojo)->count(),
            ];
        })->all();
    }

    /**
     * Minutos promedio entre que se abre un caso y alguien lo toma por primera vez, por nivel.
     * Solo cuenta casos creados en la ventana que ya fueron tomados; null si no hay ninguno.
     *
     * @return array{rojo: int|null, amarillo: int|null}
     */
    private function primerContacto(CarbonInterface $desde): array
    {
        $filas = DB::table('casos')
            ->join('caso_eventos', fn ($join) => $join
                ->on('caso_eventos.caso_id', '=', 'casos.id')
                ->where('caso_eventos.tipo', TipoEventoCaso::Tomado->value))
            ->where('casos.created_at', '>=', $desde)
            ->groupBy('casos.id', 'casos.nivel', 'casos.created_at')
            ->get(['casos.nivel', 'casos.created_at', DB::raw('min(caso_eventos.created_at) as primer_contacto')]);

        $promedio = function (NivelCaso $nivel) use ($filas): ?int {
            $minutos = $filas->where('nivel', $nivel->value)
                ->map(fn ($fila): int => (int) Carbon::parse($fila->created_at)->diffInMinutes(Carbon::parse($fila->primer_contacto), true));

            return $minutos->isEmpty() ? null : (int) round($minutos->avg());
        };

        return ['rojo' => $promedio(NivelCaso::Rojo), 'amarillo' => $promedio(NivelCaso::Amarillo)];
    }

    /**
     * Derivaciones hechas en la ventana, agrupadas por destino, de más a menos.
     *
     * @return array<int, array{destino: string, total: int}>
     */
    private function derivaciones(CarbonInterface $desde): array
    {
        return DB::table('caso_eventos')
            ->join('destinos_derivacion', 'destinos_derivacion.id', '=', 'caso_eventos.destino_id')
            ->where('caso_eventos.tipo', TipoEventoCaso::Derivado->value)
            ->where('caso_eventos.created_at', '>=', $desde)
            ->groupBy('destinos_derivacion.nombre')
            ->orderByDesc(DB::raw('count(*)'))
            ->get(['destinos_derivacion.nombre as destino', DB::raw('count(*) as total')])
            ->map(fn ($fila): array => ['destino' => $fila->destino, 'total' => (int) $fila->total])
            ->all();
    }
}
