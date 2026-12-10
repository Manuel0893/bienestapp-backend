<?php

namespace App\Services;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use App\Enums\NivelCaso;
use App\Models\AppUser;
use App\Models\Caso;
use App\Models\CheckIn;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos del módulo «Registro» del panel: lo que cada persona marca a diario en la app, su semana
 * y un color de seguimiento (verde, amarillo o rojo).
 *
 * Privacidad: solo muestra el alias (nunca nombre, RUT ni teléfono). El texto de las notas de los check-ins
 * solo se incluye para el profesional asignado al caso abierto de la persona. Por defecto solo aparecen quienes dieron el permiso «compartir con el profesional»
 * (`config('panel.registro_requiere_consentimiento')`).
 */
class RegistroPanelService
{
    /** Días que abarca la semana de seguimiento (hoy y los 6 anteriores). */
    public const int DIAS_SEMANA = 7;

    /** Tope de personas y de registros recientes que se envían a la pantalla. */
    private const int MAX_PERSONAS = 200;

    private const int MAX_RECIENTES = 40;

    /** Orden de gravedad: sirve para ordenar y para comparar niveles. */
    private const array PESO_NIVEL = ['rojo' => 0, 'amarillo' => 1, 'verde' => 2];

    /**
     * @return array{
     *     personas: array<int, array<string, mixed>>,
     *     recientes: array<int, array<string, mixed>>,
     *     resumen: array{rojo: int, amarillo: int, verde: int, total: int, sin_respuesta_hoy: int},
     *     motivos: array<int, array{valor: string, etiqueta: string, total: int}>,
     *     dias: array<int, array{fecha: string, etiqueta: string}>,
     *     generado_at: string
     * }
     */
    public function listado(User $profesional): array
    {
        $hoy = now()->startOfDay();
        $dias = collect(range(self::DIAS_SEMANA - 1, 0))
            ->map(fn (int $atras) => $hoy->copy()->subDays($atras));

        $appUsers = $this->personasVisibles()->with('comuna')->orderBy('alias')->limit(self::MAX_PERSONAS)->get();
        $ids = $appUsers->modelKeys();

        // Check-ins de la semana de todas esas personas, en una sola consulta (evita una consulta por persona).
        $checkIns = CheckIn::query()
            ->vigentes()
            ->whereIn('app_user_id', $ids)
            ->where('registrado_at', '>=', $dias->first())
            ->orderBy('registrado_at')
            ->get()
            ->groupBy('app_user_id');

        // `groupBy` devuelve una colección de colecciones, como `Object.groupBy` en JS.
        $casosAbiertos = Caso::query()
            ->abiertos()
            ->whereIn('app_user_id', $ids)
            ->get()
            ->groupBy('app_user_id');

        $emergencias = $this->diasConEmergencia($ids, $dias->first());

        $personas = $appUsers
            ->map(fn (AppUser $appUser): array => $this->fila(
                $appUser,
                $checkIns->get($appUser->id, collect()),
                $casosAbiertos->get($appUser->id, collect()),
                $dias,
                $profesional,
                $emergencias->get($appUser->id, []),
            ))
            ->sort(fn (array $a, array $b): int => [self::PESO_NIVEL[$a['nivel']], $a['alias']] <=> [self::PESO_NIVEL[$b['nivel']], $b['alias']])
            ->values();

        return [
            'personas' => $personas->all(),
            'recientes' => $this->recientes($ids, $appUsers),
            'resumen' => [
                'rojo' => $personas->where('nivel', 'rojo')->count(),
                'amarillo' => $personas->where('nivel', 'amarillo')->count(),
                'verde' => $personas->where('nivel', 'verde')->count(),
                'total' => $personas->count(),
                'sin_respuesta_hoy' => $personas->where('respondio_hoy', false)->count(),
            ],
            'motivos' => $this->totalesPorMotivo($personas),
            'dias' => $dias->map(fn ($dia): array => [
                'fecha' => $dia->toDateString(),
                'etiqueta' => $this->formatoEnEspanol($dia, 'dd D'),
            ])->all(),
            'generado_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Registro de la semana de una persona, día por día, para el detalle de un caso.
     * La nota que escribió la persona solo se incluye si `$conNotas` es true (el profesional asignado).
     *
     * @return array{dias: array<int, array<string, mixed>>, conteo: array{bien: int, mal: int, omitidos: int}, motivos: array<int, array{valor: string, etiqueta: string, total: int}>}
     */
    public function semanaDe(AppUser $appUser, bool $conNotas): array
    {
        $hoy = now()->startOfDay();
        $desde = $hoy->copy()->subDays(self::DIAS_SEMANA - 1);

        $porDia = $appUser->checkIns()
            ->vigentes()
            ->where('registrado_at', '>=', $desde)
            ->orderBy('registrado_at')
            ->get()
            ->groupBy(fn (CheckIn $c): string => $c->registrado_at->toDateString())
            ->map(fn (Collection $delDia): CheckIn => $delDia->last());

        $emergencias = $this->diasConEmergencia([$appUser->id], $desde)->get($appUser->id, []);

        // Del día más reciente al más antiguo: lo de hoy se lee primero.
        $dias = collect(range(0, self::DIAS_SEMANA - 1))->map(function (int $atras) use ($hoy, $porDia, $conNotas, $emergencias): array {
            $dia = $hoy->copy()->subDays($atras);
            $registro = $porDia->get($dia->toDateString());

            return [
                'fecha' => $dia->toDateString(),
                'etiqueta' => $this->formatoEnEspanol($dia, 'dddd D'),
                'estado' => $registro?->estado->value,
                'estado_etiqueta' => $registro?->estado->etiqueta(),
                'motivo' => $registro?->motivo?->value,
                'motivo_etiqueta' => $registro?->motivo?->etiqueta(),
                'submotivo_etiqueta' => $registro === null ? null : $this->submotivoEtiqueta($registro),
                'hora' => $registro?->registrado_at->format('H:i'),
                'nota' => $conNotas ? $registro?->nota : null,
                'emergencia' => in_array($dia->toDateString(), $emergencias, true),
            ];
        })->all();

        $conteo = $this->contarEstados($porDia->values());

        return [
            'dias' => $dias,
            'conteo' => $conteo,
            'motivos' => $this->contarMotivos($porDia->values()),
        ];
    }

    /**
     * Personas que el panel puede mostrar: con el permiso de compartir vigente (si la configuración lo exige).
     *
     * @return Builder<AppUser>
     */
    private function personasVisibles(): Builder
    {
        return AppUser::query()->when(
            config('panel.registro_requiere_consentimiento'),
            fn (Builder $consulta) => $consulta->whereHas('consentimientos', fn (Builder $c) => $c
                ->activos()
                ->whereHas('tipoConsentimiento', fn (Builder $t) => $t->where('codigo', ConsentimientoService::COMPARTIR_PROFESIONAL))),
        );
    }

    /**
     * @param  Collection<int, CheckIn>  $checkIns  De la semana, del más antiguo al más nuevo.
     * @param  Collection<int, Caso>  $casos  Casos abiertos de la persona.
     * @param  Collection<int, covariant CarbonInterface>  $dias
     * @param  array<int, string>  $diasEmergencia  Fechas (Y-m-d) en que hubo una emergencia.
     * @return array<string, mixed>
     */
    private function fila(AppUser $appUser, Collection $checkIns, Collection $casos, Collection $dias, User $profesional, array $diasEmergencia = []): array
    {
        // La nota escrita por la persona solo la ve el profesional asignado a su caso abierto.
        $conNotas = $casos->contains(fn (Caso $c): bool => $c->asignado_a === $profesional->id);

        // Un registro por día: el último que marcó ese día.
        $porDia = $checkIns->groupBy(fn (CheckIn $c): string => $c->registrado_at->toDateString())
            ->map(fn (Collection $delDia): CheckIn => $delDia->last());

        $semana = $dias->map(function ($dia) use ($porDia, $conNotas, $diasEmergencia): array {
            $registro = $porDia->get($dia->toDateString());

            return [
                'fecha' => $dia->toDateString(),
                'dia' => $this->formatoEnEspanol($dia, 'dddd D'),
                'hora' => $registro?->registrado_at->format('H:i'),
                'estado' => $registro?->estado->value,
                'etiqueta' => $registro?->estado->etiqueta(),
                'motivo' => $registro?->motivo?->etiqueta(),
                'submotivo' => $registro === null ? null : $this->submotivoEtiqueta($registro),
                'nota' => $conNotas ? $registro?->nota : null,
                'emergencia' => in_array($dia->toDateString(), $diasEmergencia, true),
            ];
        })->all();

        $conteo = $this->contarEstados($porDia->values());
        $negativos = $conteo['mal'];
        $ultimo = $checkIns->filter(fn (CheckIn $c): bool => $c->estado !== EstadoCheckIn::Omitido)->last();

        // Caso abierto más grave (el rojo manda sobre el amarillo) para enlazarlo desde la fila.
        $caso = $casos->sortBy(fn (Caso $c): int => $c->nivel === NivelCaso::Rojo ? 0 : 1)->first();

        return [
            'id' => $appUser->id,
            'alias' => $appUser->alias,
            'comuna' => $appUser->comuna?->nombre,
            'nivel' => $this->nivel($caso, $negativos),
            'semana' => $semana,
            // Emergencia: activó el botón de ayuda esta semana y su caso sigue abierto en rojo.
            'en_emergencia' => $diasEmergencia !== [] && $caso?->nivel === NivelCaso::Rojo,
            'conteo' => $conteo,
            'respondio_hoy' => $porDia->has($dias->last()->toDateString())
                && $porDia->get($dias->last()->toDateString())->estado !== EstadoCheckIn::Omitido,
            'ultimo_estado' => $ultimo?->estado->value,
            'ultimo_etiqueta' => $ultimo?->estado->etiqueta(),
            'ultimo_motivo' => $ultimo?->motivo?->etiqueta(),
            'ultimo_submotivo' => $ultimo === null ? null : $this->submotivoEtiqueta($ultimo),
            'motivos' => $this->contarMotivos($porDia->values()),
            'ultimo_at' => $ultimo?->registrado_at->toIso8601String(),
            // Solo se enlaza el caso si este profesional puede verlo según la política.
            'caso_id' => $caso !== null && $profesional->can('view', $caso) ? $caso->id : null,
        ];
    }

    /**
     * Resume los registros de la semana (uno por día): bien, mal (cualquier estado negativo, también los anteriores
     * «cansado», «mal emocional» y «mal físico») y días sin respuesta.
     *
     * @param  Collection<int, CheckIn>  $registros
     * @return array{bien: int, mal: int, omitidos: int}
     */
    private function contarEstados(Collection $registros): array
    {
        return [
            'bien' => $registros->filter(fn (CheckIn $c): bool => $c->estado === EstadoCheckIn::Bien)->count(),
            'mal' => $registros->filter(fn (CheckIn $c): bool => $c->estado->esNegativo())->count(),
            'omitidos' => $registros->filter(fn (CheckIn $c): bool => $c->estado === EstadoCheckIn::Omitido)->count(),
        ];
    }

    /**
     * Cuántas veces aparece cada motivo en los registros dados (siempre devuelve los cuatro, con 0 si no aparece).
     *
     * @param  Collection<int, CheckIn>  $registros
     * @return array<int, array{valor: string, etiqueta: string, total: int}>
     */
    private function contarMotivos(Collection $registros): array
    {
        return array_map(
            fn (MotivoCheckIn $motivo): array => [
                'valor' => $motivo->value,
                'etiqueta' => $motivo->etiqueta(),
                'total' => $registros->filter(fn (CheckIn $c): bool => $c->motivo === $motivo)->count(),
            ],
            MotivoCheckIn::cases(),
        );
    }

    /**
     * Suma los motivos de todas las personas de la lista (cada fila trae su propio conteo).
     *
     * @param  Collection<int, array<string, mixed>>  $personas
     * @return array<int, array{valor: string, etiqueta: string, total: int}>
     */
    private function totalesPorMotivo(Collection $personas): array
    {
        return array_map(
            fn (MotivoCheckIn $motivo): array => [
                'valor' => $motivo->value,
                'etiqueta' => $motivo->etiqueta(),
                'total' => (int) $personas->sum(fn (array $p): int => collect((array) $p['motivos'])->firstWhere('valor', $motivo->value)['total'] ?? 0),
            ],
            MotivoCheckIn::cases(),
        );
    }

    /**
     * Días (Y-m-d) en que cada persona activó el botón de ayuda desde `$desde`, por id de persona.
     * Se lee del motivo «Solicitud directa del usuario» de sus casos, con su fecha de detección.
     *
     * @param  array<int, int>  $appUserIds
     * @return Collection<int, array<int, string>>
     */
    private function diasConEmergencia(array $appUserIds, \DateTimeInterface $desde): Collection
    {
        return DB::table('caso_motivo')
            ->join('casos', 'casos.id', '=', 'caso_motivo.caso_id')
            ->join('motivos', 'motivos.id', '=', 'caso_motivo.motivo_id')
            ->where('motivos.nombre', TriajeService::MOTIVO_SOLICITUD)
            ->whereIn('casos.app_user_id', $appUserIds)
            ->where('caso_motivo.detectado_at', '>=', $desde)
            ->get(['casos.app_user_id', 'caso_motivo.detectado_at'])
            ->groupBy('app_user_id')
            ->map(fn (Collection $filas): array => $filas
                ->map(fn (object $f): string => Carbon::parse($f->detectado_at)->toDateString())
                ->unique()
                ->values()
                ->all());
    }

    /**
     * Texto del motivo específico que la persona eligió en la app (p. ej. «Hostigamiento»), o null si no eligió.
     */
    private function submotivoEtiqueta(CheckIn $checkIn): ?string
    {
        if ($checkIn->submotivo === null) {
            return null;
        }

        return $checkIn->motivo?->subopciones()[$checkIn->submotivo] ?? null;
    }

    /**
     * Color de seguimiento: lo que diga el caso abierto manda; sin caso, varias respuestas negativas en la semana dan amarillo.
     */
    private function nivel(?Caso $caso, int $negativosEnLaSemana): string
    {
        if ($caso?->nivel === NivelCaso::Rojo) {
            return 'rojo';
        }

        if ($caso?->nivel === NivelCaso::Amarillo || $negativosEnLaSemana >= (int) config('seguimiento.triaje.amarillo_dias_mal')) {
            return 'amarillo';
        }

        return 'verde';
    }

    /**
     * Últimos registros respondidos, de más nuevo a más antiguo.
     *
     * @param  array<int, int>  $ids
     * @param  Collection<int, AppUser>  $appUsers
     * @return array<int, array<string, mixed>>
     */
    private function recientes(array $ids, Collection $appUsers): array
    {
        $alias = $appUsers->pluck('alias', 'id');

        return CheckIn::query()
            ->respondidos()
            ->whereIn('app_user_id', $ids)
            ->latest('registrado_at')
            ->latest('id')
            ->limit(self::MAX_RECIENTES)
            ->get()
            ->map(fn (CheckIn $c): array => [
                'id' => $c->id,
                'alias' => $alias->get($c->app_user_id),
                'estado' => $c->estado->value,
                'etiqueta' => $c->estado->etiqueta(),
                'motivo' => $c->motivo?->etiqueta(),
                'submotivo' => $this->submotivoEtiqueta($c),
                'registrado_at' => $c->registrado_at->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Formatea la fecha en español, sin depender del idioma global de la aplicación.
     */
    private function formatoEnEspanol(CarbonInterface $fecha, string $formato): string
    {
        return $fecha->locale('es')->isoFormat($formato);
    }
}
