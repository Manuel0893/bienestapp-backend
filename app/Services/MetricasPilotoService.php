<?php

namespace App\Services;

use App\Enums\EstadoCheckIn;
use App\Enums\EstadoRevisionOrientacion;
use App\Enums\NivelCaso;
use App\Enums\TipoEventoCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\OrientacionIa;
use App\Models\Profesional;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Métricas del piloto (ver docs/plan-evaluacion-piloto.md). Solo devuelve totales y proporciones:
 * nunca filas por persona, alias, ids ni `codigo_interno`. Si un resultado se basa en menos de
 * `MINIMO_GRUPO` personas, el valor se oculta (estado "suprimida").
 *
 * Las métricas que dependen de cambios aún no construidos (E1 → C1, E3 → C4, E4 → C2) salen como "pendiente".
 */
class MetricasPilotoService
{
    /** Ningún resultado se muestra si se basa en menos personas que esto. */
    public const int MINIMO_GRUPO = 5;

    /** Metas propuestas en el plan del piloto. */
    public const int META_ADHERENCIA = 60;

    public const int META_RETENCION = 50;

    public const int META_ROJO_MINUTOS = 30;

    public const int META_AMARILLO_DIAS_HABILES = 2;

    public const int META_AMARILLO_PORCENTAJE = 90;

    public const int META_CARGA_MAXIMA = 80;

    /** Fórmulas en lenguaje simple, tal como las define docs/plan-evaluacion-piloto.md. */
    private const array FORMULAS = [
        'U1' => 'Check-ins respondidos ÷ días laborales de la jornada de cada persona',
        'U2' => 'Personas con al menos 1 check-in en las semanas 7 y 8 ÷ personas inscritas',
        'U3' => 'Personas inscritas ÷ funcionarios invitados',
        'R1' => 'Casos rojos con primer contacto en ≤ 30 min de jornada ÷ casos rojos abiertos',
        'R2' => 'Casos amarillos con primer contacto en ≤ 2 días hábiles ÷ casos amarillos abiertos',
        'R3' => 'Casos abiertos ÷ cupo total del equipo, promedio de las semanas',
        'E1' => 'Personas con caso que nunca habían consultado ÷ personas con caso',
        'E2' => 'Personas cuyo % de días «bien» sube tras el caso ÷ personas con ventana completa (valor: promedio de la diferencia, en pp)',
        'E3' => 'Puntaje de cierre − puntaje de inicio, mismas personas',
        'E4' => 'Derivaciones donde la persona llegó ÷ derivaciones',
        'IA' => 'Orientaciones confirmadas ÷ orientaciones revisadas',
    ];

    /** Ventana de comparación de E2, en días antes y después del caso. */
    public const int VENTANA_E2_DIAS = 28;

    /**
     * @return array{
     *     periodo: array{desde: string, hasta: string},
     *     minimo_grupo: int,
     *     metricas: list<array<string, mixed>>,
     *     series: array<string, mixed>
     * }
     */
    public function calcular(CarbonInterface $desde, CarbonInterface $hasta, ?int $invitados = null): array
    {
        // Se trabaja con fechas inmutables (en TS sería como no mutar el Date original).
        $desde = CarbonImmutable::instance($desde)->startOfDay();
        $hasta = CarbonImmutable::instance($hasta)->endOfDay();
        $tope = $hasta->isFuture() ? CarbonImmutable::now() : $hasta;

        $adherencia = $this->adherencia($desde, $tope);
        [$rojos, $amarillos] = $this->tiemposDeContacto($desde, $hasta);
        $casosSemanales = $this->casosSemanales($desde, $tope);
        $cargaSemanal = $this->cargaSemanal($desde, $tope);

        return [
            'periodo' => ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()],
            'minimo_grupo' => self::MINIMO_GRUPO,
            'metricas' => [
                $adherencia['metrica'],
                $this->retencion($desde, $hasta),
                $this->inscripcion($hasta, $invitados),
                $rojos,
                $amarillos,
                $this->cargaDelEquipo($desde, $tope),
                $this->pendiente('E1', 'Primera consulta', 'Falta la pregunta del registro (C1).'),
                $this->evolucion($desde, $tope),
                $this->pendiente('E3', 'Cambio en el cuestionario', 'Falta el cuestionario de inicio y cierre (C4).'),
                $this->pendiente('E4', 'Derivaciones concretadas', 'Falta el seguimiento de derivaciones (C2).'),
                $this->coincidenciaIa($desde, $hasta),
            ],
            'series' => [
                'adherencia_semanal' => $adherencia['semanas'],
                'casos_semanales' => $casosSemanales,
                'estados' => $this->distribucionDeEstados($desde, $hasta),
                'derivaciones' => $this->derivaciones($desde, $hasta),
                'carga_semanal' => $cargaSemanal,
                'tabla_semanal' => $this->tablaSemanal($adherencia['semanas'], $casosSemanales, $cargaSemanal),
            ],
        ];
    }

    /**
     * Una fila por semana con todas las series juntas, para la tabla de datos y el CSV.
     *
     * @param  array<int, array{inicio: string, valor: float|null}>  $adherencia
     * @param  array<int, array{inicio: string, amarillo: int, rojo: int, resueltos: int}>  $casos
     * @param  array<int, array{inicio: string, valor: float|null}>  $carga
     * @return array<int, array{semana: int, inicio: string, adherencia: float|null, amarillos: int, rojos: int, resueltos: int, carga: float|null}>
     */
    private function tablaSemanal(array $adherencia, array $casos, array $carga): array
    {
        // Se indexa por lunes de la semana (en TS sería un Map<string, ...>).
        $adherenciaPorSemana = array_column($adherencia, 'valor', 'inicio');
        $casosPorSemana = array_column($casos, null, 'inicio');
        $filas = [];

        foreach ($carga as $i => $semana) {
            $inicio = $semana['inicio'];
            $filas[] = [
                'semana' => $i + 1,
                'inicio' => $inicio,
                'adherencia' => $adherenciaPorSemana[$inicio] ?? null,
                'amarillos' => $casosPorSemana[$inicio]['amarillo'] ?? 0,
                'rojos' => $casosPorSemana[$inicio]['rojo'] ?? 0,
                'resueltos' => $casosPorSemana[$inicio]['resueltos'] ?? 0,
                'carga' => $semana['valor'],
            ];
        }

        return $filas;
    }

    /**
     * Informe de datos en CSV (separador «;» y BOM para que Excel en español lo abra bien).
     * Mismas cifras agregadas y misma supresión que la pantalla: no incluye filas por persona.
     *
     * @param  array<string, mixed>  $informe  Resultado de calcular().
     */
    public function aCsv(array $informe): string
    {
        $salida = fopen('php://temp', 'r+') ?: throw new RuntimeException('No se pudo abrir el buffer temporal del CSV.');
        $fila = fn (array $campos) => fputcsv($salida, $campos, ';', '"', '\\');

        $fila(['Bienestapp - Informe de datos del piloto']);
        $fila(['Periodo', $informe['periodo']['desde'], $informe['periodo']['hasta']]);
        $fila(['Regla', 'Ningun resultado para grupos de menos de '.$informe['minimo_grupo'].' personas ("< '.$informe['minimo_grupo'].'")']);
        $fila([]);

        $fila(['INDICADORES']);
        $fila(['ID', 'Indicador', 'Formula', 'Numerador', 'Denominador', 'Valor', 'Unidad', 'Meta', 'Estado', 'Personas', 'Nota']);
        foreach ($informe['metricas'] as $m) {
            $fila([
                $m['id'], $m['nombre'], $m['formula'], $m['numerador'] ?? '', $m['denominador'] ?? '',
                $m['estado'] === 'suprimida' ? '< '.$informe['minimo_grupo'] : ($m['valor'] ?? ''),
                $m['unidad'], $m['meta'], $m['estado'], $m['personas'] ?? '', $m['nota'],
            ]);
        }
        $fila([]);

        $fila(['DATOS POR SEMANA']);
        $fila(['Semana', 'Inicio (lunes)', 'Adherencia %', 'Casos amarillos nuevos', 'Casos rojos nuevos', 'Casos resueltos', 'Carga del equipo %']);
        foreach ($informe['series']['tabla_semanal'] as $s) {
            $fila([$s['semana'], $s['inicio'], $s['adherencia'] ?? '', $s['amarillos'], $s['rojos'], $s['resueltos'], $s['carga'] ?? '']);
        }
        $fila([]);

        $fila(['CHECK-INS RESPONDIDOS POR ESTADO']);
        $fila(['Estado', 'Total']);
        if ($informe['series']['estados']['suprimida']) {
            $fila(['(oculto)', '< '.$informe['minimo_grupo']]);
        } else {
            foreach ($informe['series']['estados']['filas'] as $e) {
                $fila([$e['etiqueta'], $e['total']]);
            }
        }
        $fila([]);

        $fila(['DERIVACIONES POR DESTINO']);
        $fila(['Destino', 'Total']);
        foreach ($informe['series']['derivaciones'] as $d) {
            $fila([$d['destino'], $d['suprimido'] ? '< '.$informe['minimo_grupo'] : $d['total']]);
        }

        rewind($salida);
        $contenido = stream_get_contents($salida);
        fclose($salida);

        return "\xEF\xBB\xBF".$contenido;
    }

    /**
     * U1: check-ins respondidos ÷ días laborales de la jornada de cada persona.
     * Un día omitido y respondido tarde cuenta como respondido (el omitido queda guardado aparte).
     *
     * @return array{metrica: array<string, mixed>, semanas: array<int, array{inicio: string, valor: float|null}>}
     */
    private function adherencia(CarbonImmutable $desde, CarbonImmutable $tope): array
    {
        $personas = AppUser::query()->where('created_at', '<=', $tope)->get();
        $porSemana = []; // semana (lunes) => ['laborales' => n, 'respondidos' => n]
        $laborales = 0;
        $respondidos = 0;
        $tardias = 0;

        $revisiones = CheckIn::query()
            ->whereBetween('registrado_at', [$desde, $tope])
            ->get(['app_user_id', 'estado', 'registrado_at'])
            ->groupBy('app_user_id');

        foreach ($personas as $persona) {
            $jornada = JornadaLaboral::de($persona);
            $inicio = $desde->max(CarbonImmutable::instance($persona->created_at)->startOfDay());
            $filas = $revisiones->get($persona->id, collect());
            $diasConRespuesta = $filas->filter(fn (CheckIn $c): bool => $c->estado !== EstadoCheckIn::Omitido)
                ->map(fn (CheckIn $c): string => $c->registrado_at->toDateString())->unique()->flip();
            $diasOmitidos = $filas->filter(fn (CheckIn $c): bool => $c->estado === EstadoCheckIn::Omitido)
                ->map(fn (CheckIn $c): string => $c->registrado_at->toDateString())->unique();

            for ($dia = $inicio; $dia->lte($tope); $dia = $dia->addDay()) {
                if (! $jornada->esDiaLaboral($dia)) {
                    continue;
                }

                $semana = $dia->startOfWeek()->toDateString();
                $porSemana[$semana] ??= ['laborales' => 0, 'respondidos' => 0];
                $porSemana[$semana]['laborales']++;
                $laborales++;

                if ($diasConRespuesta->has($dia->toDateString())) {
                    $porSemana[$semana]['respondidos']++;
                    $respondidos++;

                    if ($diasOmitidos->contains($dia->toDateString())) {
                        $tardias++;
                    }
                }
            }
        }

        ksort($porSemana);
        $semanas = [];
        foreach ($porSemana as $inicio => $datos) {
            $semanas[] = [
                'inicio' => $inicio,
                'valor' => round(100 * $datos['respondidos'] / $datos['laborales'], 1),
            ];
        }

        $porcentaje = $laborales > 0 ? round(100 * $respondidos / $laborales, 1) : null;
        $metrica = $this->metrica(
            'U1', 'Adherencia', $porcentaje, '%', '≥ 60%', $personas->count(),
            $porcentaje === null ? null : $porcentaje >= self::META_ADHERENCIA,
            "{$respondidos} de {$laborales} días laborales respondidos; {$tardias} fueron respuestas tardías.",
            numerador: $respondidos, denominador: $laborales,
        );

        return ['metrica' => $metrica, 'semanas' => $semanas];
    }

    /**
     * U2: personas con al menos un check-in en las semanas 7 y 8 ÷ inscritas.
     *
     * @return array<string, mixed>
     */
    private function retencion(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $inicio = $desde->addWeeks(6);
        $fin = $desde->addWeeks(8)->subSecond();

        if ($hasta->lt($fin)) {
            return $this->pendiente('U2', 'Retención', 'El período aún no incluye las semanas 7 y 8.');
        }

        $inscritas = AppUser::query()->where('created_at', '<=', $fin)->pluck('id');
        $retenidas = CheckIn::query()
            ->whereIn('app_user_id', $inscritas)
            ->where('estado', '!=', EstadoCheckIn::Omitido)
            ->whereBetween('registrado_at', [$inicio, $fin])
            ->distinct()->count('app_user_id');

        $porcentaje = $inscritas->isEmpty() ? null : round(100 * $retenidas / $inscritas->count(), 1);

        return $this->metrica(
            'U2', 'Retención', $porcentaje, '%', '≥ 50%', $inscritas->count(),
            $porcentaje === null ? null : $porcentaje >= self::META_RETENCION,
            "{$retenidas} de {$inscritas->count()} inscritas respondieron en las semanas 7 y 8.",
            numerador: $retenidas, denominador: $inscritas->count(),
        );
    }

    /**
     * U3: inscritas ÷ funcionarios invitados. Las invitaciones se registran fuera del sistema.
     *
     * @return array<string, mixed>
     */
    private function inscripcion(CarbonImmutable $hasta, ?int $invitados): array
    {
        $inscritas = AppUser::query()->where('created_at', '<=', $hasta)->count();

        if ($invitados === null || $invitados <= 0) {
            return $this->metrica('U3', 'Inscripción', null, '%', 'Contexto', $inscritas, null,
                "{$inscritas} personas inscritas. Falta indicar cuántos funcionarios fueron invitados (dato externo).", 'pendiente');
        }

        return $this->metrica('U3', 'Inscripción', round(100 * $inscritas / $invitados, 1), '%', 'Contexto', $inscritas, null,
            "{$inscritas} inscritas de {$invitados} invitados.", numerador: $inscritas, denominador: $invitados);
    }

    /**
     * R1 y R2: minutos de jornada entre la apertura del caso y el primer evento `tomado` o `llamada_registrada`.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function tiemposDeContacto(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $casos = Caso::query()
            ->with('appUser')
            ->whereBetween('abierto_at', [$desde, $hasta])
            ->get();

        $primerContacto = DB::table('caso_eventos')
            ->whereIn('caso_id', $casos->pluck('id'))
            ->whereIn('tipo', [TipoEventoCaso::Tomado->value, TipoEventoCaso::LlamadaRegistrada->value])
            ->groupBy('caso_id')
            ->pluck(DB::raw('min(created_at)'), 'caso_id');

        $evaluar = function (NivelCaso $nivel, int $limiteMinutos, bool $enDiasHabiles) use ($casos, $primerContacto): array {
            $delNivel = $casos->where('nivel', $nivel);
            $dentro = 0;
            $sinContacto = 0;

            foreach ($delNivel as $caso) {
                $jornada = JornadaLaboral::de($caso->appUser);
                $limite = $enDiasHabiles ? $limiteMinutos * $jornada->minutosPorDia() : $limiteMinutos;
                $contacto = $primerContacto[$caso->id] ?? null;

                if ($contacto === null) {
                    // Sin contacto: solo incumple si ya pasó el plazo desde la apertura.
                    $espera = $jornada->minutosLaboralesEntre($caso->abierto_at, now());
                    if ($espera > $limite) {
                        $sinContacto++;
                    }

                    continue;
                }

                if ($jornada->minutosLaboralesEntre($caso->abierto_at, CarbonImmutable::parse($contacto)) <= $limite) {
                    $dentro++;
                }
            }

            return [$delNivel, $dentro, $sinContacto];
        };

        [$rojos, $rojosDentro, $rojosSin] = $evaluar(NivelCaso::Rojo, self::META_ROJO_MINUTOS, false);
        [$amarillos, $amarillosDentro, $amarillosSin] = $evaluar(NivelCaso::Amarillo, self::META_AMARILLO_DIAS_HABILES, true);

        $r1 = $rojos->isEmpty() ? null : round(100 * $rojosDentro / $rojos->count(), 1);
        $r2 = $amarillos->isEmpty() ? null : round(100 * $amarillosDentro / $amarillos->count(), 1);

        return [
            $this->metrica('R1', 'Contacto en rojo ≤ 30 min', $r1, '%', '100%', $rojos->pluck('app_user_id')->unique()->count(),
                $r1 === null ? null : $r1 >= 100,
                "{$rojosDentro} de {$rojos->count()} casos rojos dentro de plazo; {$rojosSin} sin contacto y fuera de plazo. Cuenta solo minutos dentro de la jornada.",
                numerador: $rojosDentro, denominador: $rojos->count()),
            $this->metrica('R2', 'Contacto en amarillo ≤ 2 días hábiles', $r2, '%', '≥ 90%', $amarillos->pluck('app_user_id')->unique()->count(),
                $r2 === null ? null : $r2 >= self::META_AMARILLO_PORCENTAJE,
                "{$amarillosDentro} de {$amarillos->count()} casos amarillos dentro de plazo; {$amarillosSin} sin contacto y fuera de plazo.",
                numerador: $amarillosDentro, denominador: $amarillos->count()),
        ];
    }

    /**
     * R3: casos abiertos por profesional ÷ cupo, promedio semanal. Es una reconstrucción aproximada:
     * usa el profesional asignado hoy y el período abierto del caso (abierto_at a cerrado_at).
     *
     * @return array<string, mixed>
     */
    private function cargaDelEquipo(CarbonImmutable $desde, CarbonImmutable $tope): array
    {
        $semanas = $this->cargaSemanal($desde, $tope);
        $valores = array_values(array_filter(array_column($semanas, 'valor'), fn ($v): bool => $v !== null));

        if ($valores === []) {
            return $this->metrica('R3', 'Carga del equipo', null, '%', '< 80%', 0, null, 'Sin profesionales con cupo o sin semanas transcurridas.');
        }

        $promedio = round(array_sum($valores) / count($valores), 1);

        // El equipo se cuenta como "personas" distintas del grupo participante: no se aplica la supresión.
        return $this->metrica('R3', 'Carga del equipo', $promedio, '%', '< 80%', self::MINIMO_GRUPO, $promedio < self::META_CARGA_MAXIMA,
            'Promedio semanal de casos abiertos sobre el cupo total del equipo (reconstruido; el cupo es el actual).');
    }

    /**
     * @return array<int, array{inicio: string, valor: float|null}>
     */
    private function cargaSemanal(CarbonImmutable $desde, CarbonImmutable $tope): array
    {
        $cupo = (int) Profesional::query()->sum('limite_casos');
        $casos = Caso::query()->whereNotNull('asignado_a')->orWhereNotNull('cerrado_at')->get(['asignado_a', 'abierto_at', 'cerrado_at']);
        $filas = [];

        for ($inicio = $desde->startOfWeek(); $inicio->lte($tope); $inicio = $inicio->addWeek()) {
            $fin = $inicio->addWeek();
            $abiertos = $casos->filter(fn (Caso $c): bool => $c->asignado_a !== null
                && $c->abierto_at !== null
                && $c->abierto_at->lt($fin)
                && ($c->cerrado_at === null || $c->cerrado_at->gte($inicio)))->count();

            $filas[] = ['inicio' => $inicio->toDateString(), 'valor' => $cupo > 0 ? round(100 * $abiertos / $cupo, 1) : null];
        }

        return $filas;
    }

    /**
     * E2: diferencia, en puntos porcentuales, del % de días "bien" 4 semanas después del caso menos 4 semanas antes.
     * Se ancla en la apertura del caso (decisión pendiente: apertura o cierre). Solo casos con ventana completa.
     *
     * @return array<string, mixed>
     */
    private function evolucion(CarbonImmutable $desde, CarbonImmutable $tope): array
    {
        $dias = self::VENTANA_E2_DIAS;
        $casos = Caso::query()->whereBetween('abierto_at', [$desde, $tope])
            ->where('abierto_at', '<=', $tope->subDays($dias))->get(['app_user_id', 'abierto_at']);

        $diferencias = [];

        foreach ($casos as $caso) {
            $antes = $this->porcentajeBien($caso->app_user_id, $caso->abierto_at->subDays($dias), $caso->abierto_at);
            $despues = $this->porcentajeBien($caso->app_user_id, $caso->abierto_at, $caso->abierto_at->addDays($dias));

            if ($antes !== null && $despues !== null) {
                $diferencias[$caso->app_user_id][] = $despues - $antes;
            }
        }

        // Un valor por persona (si tuvo varios casos, el promedio), para que nadie pese más que otra.
        $porPersona = array_map(fn (array $d): float => array_sum($d) / count($d), $diferencias);
        $personas = count($porPersona);

        if ($personas === 0) {
            return $this->metrica('E2', 'Evolución tras la atención', null, 'pp', 'Positiva en la mayoría', 0, null,
                'Sin casos con 4 semanas de check-ins antes y después.');
        }

        $positivas = count(array_filter($porPersona, fn (float $d): bool => $d > 0));

        return $this->metrica('E2', 'Evolución tras la atención', round(array_sum($porPersona) / $personas, 1), 'pp',
            'Positiva en la mayoría', $personas, $positivas > $personas / 2,
            "{$positivas} de {$personas} personas mejoran (puntos porcentuales de días «bien»).", numerador: $positivas, denominador: $personas);
    }

    private function porcentajeBien(int $appUserId, CarbonInterface $desde, CarbonInterface $hasta): ?float
    {
        $filas = CheckIn::query()->where('app_user_id', $appUserId)
            ->where('estado', '!=', EstadoCheckIn::Omitido)
            ->where('registrado_at', '>=', $desde)->where('registrado_at', '<', $hasta)
            ->get(['estado']);

        return $filas->isEmpty() ? null : 100 * $filas->where('estado', EstadoCheckIn::Bien)->count() / $filas->count();
    }

    /**
     * Coincidencia IA–profesional: orientaciones confirmadas ÷ revisadas. Informativa, sin meta.
     *
     * @return array<string, mixed>
     */
    private function coincidenciaIa(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        if (! config('asistente.habilitado')) {
            return $this->pendiente('IA', 'Coincidencia IA–profesional', 'La IA está desactivada en este piloto (implementación futura).');
        }

        $revisadas = OrientacionIa::query()
            ->join('casos', 'casos.id', '=', 'orientaciones_ia.caso_id')
            ->where('orientaciones_ia.estado_revision', '!=', EstadoRevisionOrientacion::Pendiente->value)
            ->whereBetween('orientaciones_ia.created_at', [$desde, $hasta])
            ->get(['orientaciones_ia.estado_revision', 'casos.app_user_id']);

        $confirmadas = $revisadas->where('estado_revision', EstadoRevisionOrientacion::Confirmada)->count();
        $porcentaje = $revisadas->isEmpty() ? null : round(100 * $confirmadas / $revisadas->count(), 1);

        return $this->metrica('IA', 'Coincidencia IA–profesional', $porcentaje, '%', 'Sin meta', $revisadas->pluck('app_user_id')->unique()->count(), null,
            "{$confirmadas} de {$revisadas->count()} orientaciones revisadas fueron confirmadas. Solo informativo.", numerador: $confirmadas, denominador: $revisadas->count());
    }

    /**
     * Casos que se abren por semana (por nivel) y casos que se cierran como resueltos.
     *
     * @return array<int, array{inicio: string, amarillo: int, rojo: int, resueltos: int}>
     */
    private function casosSemanales(CarbonImmutable $desde, CarbonImmutable $tope): array
    {
        $casos = Caso::query()->where(function ($q) use ($desde, $tope): void {
            $q->whereBetween('abierto_at', [$desde, $tope])->orWhereBetween('cerrado_at', [$desde, $tope]);
        })->get(['nivel', 'abierto_at', 'cerrado_at', 'resuelto_verde']);

        $filas = [];
        for ($inicio = $desde->startOfWeek(); $inicio->lte($tope); $inicio = $inicio->addWeek()) {
            $fin = $inicio->addWeek();
            $abiertos = $casos->filter(fn (Caso $c): bool => $c->abierto_at !== null && $c->abierto_at->gte($inicio) && $c->abierto_at->lt($fin));

            $filas[] = [
                'inicio' => $inicio->toDateString(),
                'amarillo' => $abiertos->where('nivel', NivelCaso::Amarillo)->count(),
                'rojo' => $abiertos->where('nivel', NivelCaso::Rojo)->count(),
                'resueltos' => $casos->filter(fn (Caso $c): bool => $c->resuelto_verde && $c->cerrado_at !== null && $c->cerrado_at->gte($inicio) && $c->cerrado_at->lt($fin))->count(),
            ];
        }

        return $filas;
    }

    /**
     * Cuántos check-ins respondidos hubo por estado. Se oculta completo si hay menos de 5 personas.
     *
     * @return array{suprimida: bool, personas: int, filas: array<int, array{estado: string, etiqueta: string, total: int}>}
     */
    private function distribucionDeEstados(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $respondidos = CheckIn::query()->where('estado', '!=', EstadoCheckIn::Omitido)->whereBetween('registrado_at', [$desde, $hasta]);
        $personas = (clone $respondidos)->distinct()->count('app_user_id');

        if ($personas < self::MINIMO_GRUPO) {
            return ['suprimida' => true, 'personas' => $personas, 'filas' => []];
        }

        $totales = $respondidos->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return [
            'suprimida' => false,
            'personas' => $personas,
            'filas' => collect(EstadoCheckIn::cases())
                ->reject(fn (EstadoCheckIn $e): bool => $e === EstadoCheckIn::Omitido)
                ->map(fn (EstadoCheckIn $e): array => ['estado' => $e->value, 'etiqueta' => $e->etiqueta(), 'total' => (int) ($totales[$e->value] ?? 0)])
                ->values()->all(),
        ];
    }

    /**
     * Derivaciones por destino. Un destino con menos de 5 derivaciones se muestra como "< 5".
     *
     * @return array<int, array{destino: string, total: int|null, suprimido: bool}>
     */
    private function derivaciones(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        return DB::table('caso_eventos')
            ->join('destinos_derivacion', 'destinos_derivacion.id', '=', 'caso_eventos.destino_id')
            ->where('caso_eventos.tipo', TipoEventoCaso::Derivado->value)
            ->whereBetween('caso_eventos.created_at', [$desde, $hasta])
            ->groupBy('destinos_derivacion.nombre')
            ->orderByDesc(DB::raw('count(*)'))
            ->get(['destinos_derivacion.nombre as destino', DB::raw('count(*) as total')])
            ->map(fn ($fila): array => [
                'destino' => $fila->destino,
                'total' => (int) $fila->total < self::MINIMO_GRUPO ? null : (int) $fila->total,
                'suprimido' => (int) $fila->total < self::MINIMO_GRUPO,
            ])->all();
    }

    /**
     * Arma una métrica aplicando la supresión de grupos pequeños.
     *
     * @return array<string, mixed>
     */
    private function metrica(string $id, string $nombre, ?float $valor, string $unidad, string $meta, int $base, ?bool $cumple, string $nota, ?string $estado = null, ?int $numerador = null, ?int $denominador = null): array
    {
        if ($estado === null) {
            $estado = match (true) {
                $valor === null => 'sin_datos',
                $base < self::MINIMO_GRUPO => 'suprimida',
                default => 'ok',
            };
        }

        $oculta = $estado === 'suprimida';

        return [
            'id' => $id,
            'nombre' => $nombre,
            'formula' => self::FORMULAS[$id] ?? '',
            'numerador' => $oculta ? null : $numerador,
            'denominador' => $oculta ? null : $denominador,
            'valor' => $oculta ? null : $valor,
            'unidad' => $unidad,
            'meta' => $meta,
            'cumple' => $oculta ? null : $cumple,
            'personas' => $oculta ? null : $base,
            'estado' => $estado,
            // La nota puede traer cifras ("3 de 4 casos"): con grupo pequeño se reemplaza para no filtrarlas.
            'nota' => $oculta ? 'Resultado oculto: se basa en menos de '.self::MINIMO_GRUPO.' personas.' : $nota,
        ];
    }

    /** @return array<string, mixed> */
    private function pendiente(string $id, string $nombre, string $nota): array
    {
        return $this->metrica($id, $nombre, null, '%', '—', 0, null, $nota, 'pendiente');
    }
}
