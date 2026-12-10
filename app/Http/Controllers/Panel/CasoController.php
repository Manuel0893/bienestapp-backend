<?php

namespace App\Http\Controllers\Panel;

use App\Enums\DestinatarioLlamada;
use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\IndexCasoRequest;
use App\Http\Resources\CasoEventoResource;
use App\Http\Resources\CasoResource;
use App\Http\Resources\LlamadaCasoResource;
use App\Http\Resources\NotaClinicaResource;
use App\Http\Resources\OrientacionIaResource;
use App\Models\Caso;
use App\Models\DestinoDerivacion;
use App\Models\Profesional;
use App\Services\AccesoExcepcionalService;
use App\Services\ConsentimientoService;
use App\Services\DerivacionService;
use App\Services\ProfesionalService;
use App\Services\RegistroPanelService;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bandeja de casos del panel de profesionales: listado y detalle (las acciones están en CasoAccionController).
 * La lógica de negocio vive en App\Services\CasoService.
 */
class CasoController extends Controller
{
    /**
     * Lista paginada de casos visibles para el profesional, con filtros.
     * Por defecto muestra solo los casos abiertos; con `estado=cerrado` muestra los cerrados.
     */
    public function index(IndexCasoRequest $request): Response
    {
        $filtros = $request->validated();
        $usuario = $request->user('web');
        $estado = $filtros['estado'] ?? null;

        $casos = Caso::query()
            ->visiblesPara($usuario)
            ->with(['appUser.comuna', 'profesional', 'motivos'])
            // `when(valor, fn)` aplica el filtro solo si `valor` no es null (como un `if` encadenable).
            ->when($estado, fn (Builder $consulta, string $estado) => $consulta->where('estado', $estado))
            ->when($estado === null, fn (Builder $consulta) => $consulta->abiertos())
            ->when($filtros['nivel'] ?? null, fn (Builder $consulta, string $nivel) => $consulta->where('nivel', $nivel))
            ->when(($filtros['asignacion'] ?? null) === 'mios', fn (Builder $consulta) => $consulta->where('asignado_a', $usuario->id))
            ->when(($filtros['asignacion'] ?? null) === 'sin_asignar', fn (Builder $consulta) => $consulta->whereNull('asignado_a'))
            ->enOrdenDeBandeja()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('panel/casos/index', [
            'casos' => CasoResource::collection($casos),
            'filtros' => [
                'nivel' => $filtros['nivel'] ?? null,
                'estado' => $estado,
                'asignacion' => $filtros['asignacion'] ?? null,
            ],
            'opciones' => [
                'niveles' => array_map(
                    fn (NivelCaso $nivel): array => ['valor' => $nivel->value, 'etiqueta' => $nivel->etiqueta()],
                    NivelCaso::cases(),
                ),
                'estados' => array_map(
                    fn (EstadoCaso $estado): array => ['valor' => $estado->value, 'etiqueta' => $estado->etiqueta()],
                    EstadoCaso::cases(),
                ),
            ],
        ]);
    }

    /**
     * Detalle de un caso con su línea de tiempo. Las notas clínicas solo se entregan
     * al profesional asignado.
     */
    public function show(
        Request $request,
        Caso $caso,
        DerivacionService $derivacion,
        ConsentimientoService $consentimientos,
        ProfesionalService $profesionales,
        RegistroPanelService $registro,
        AccesoExcepcionalService $accesos,
    ): Response {
        // Lanza 403 si CasoPolicy::view lo niega.
        Gate::authorize('view', $caso);

        // Un administrador solo llega aquí con acceso excepcional: cada caso que abre queda registrado.
        if ($request->user('web')->esAdministrador()) {
            $accesos->registrarConsulta($request->user('web'), $caso);
        }

        $caso->load([
            'appUser.comuna',
            'appUser.rubro',
            'appUser.organizacion',
            'appUser.cargo',
            'profesional',
            'motivos',
            'eventos' => fn ($eventos) => $eventos->orderBy('id')->with(['user', 'destino']),
            'notas' => fn ($notas) => $notas->latest('id')->with('user'),
            'llamadas' => fn ($llamadas) => $llamadas->latest('id')->with('user'),
            'orientaciones' => fn ($orientaciones) => $orientaciones->latest('id')->limit(10)->with(['caso', 'checkIn', 'revisadaPor']),
        ]);

        $esAsignado = $caso->asignado_a === $request->user('web')->id;

        return Inertia::render('panel/casos/show', [
            'caso' => (new CasoResource($caso))->resolve($request),
            'rubro' => $caso->appUser->rubro?->nombre,
            'organizacion' => $caso->appUser->organizacion?->nombre,
            'cargo' => $caso->appUser->cargo?->nombre,
            // Lo que marcó la persona en los últimos 7 días. Sus notas escritas solo las ve el profesional asignado.
            'registro_semanal' => $registro->semanaDe($caso->appUser, $esAsignado),
            'eventos' => CasoEventoResource::collection($caso->eventos)->resolve($request),
            'notas' => $esAsignado
                ? NotaClinicaResource::collection($caso->notas)->resolve($request)
                : [],
            // Llamadas registradas (texto sensible del acompañamiento): solo para el profesional asignado, como las notas.
            'llamadas' => $esAsignado
                ? LlamadaCasoResource::collection($caso->llamadas)->resolve($request)
                : [],
            // Orientaciones de la IA (resumen del texto de la persona): solo el profesional asignado, como las notas.
            'orientaciones' => $esAsignado
                ? OrientacionIaResource::collection($caso->orientaciones)->resolve($request)
                : [],
            // A quién se puede llamar desde el panel (con el número, si es un servicio de emergencia).
            'destinatarios_llamada' => $request->user('web')->can('registrarLlamada', $caso)
                ? array_map(fn (DestinatarioLlamada $d): array => [
                    'valor' => $d->value,
                    'etiqueta' => $d->etiqueta(),
                    'telefono' => $d->telefono(),
                ], DestinatarioLlamada::cases())
                : [],
            // Protocolo de emergencia: nunca se envía la identidad aquí, solo si se puede consultar.
            'emergencia' => [
                'disponible' => $request->user('web')->can('verIdentidadEmergencia', $caso),
                'consentimiento' => $request->user('web')->can('verIdentidadEmergencia', $caso)
                    && $consentimientos->tiene($caso->appUser, ConsentimientoService::IDENTIDAD_EMERGENCIA),
            ],
            // Duraciones (en horas) que el profesional puede elegir al habilitar el botón de ayuda.
            'ayuda_horas' => config('seguimiento.ayuda_horas_habilitacion'),
            // Profesionales a los que un supervisor puede reasignar el caso, con su carga actual.
            'candidatos' => $request->user('web')->can('reasignar', $caso)
                ? Profesional::query()->with('user')->get()
                    ->reject(fn (Profesional $p): bool => $p->user_id === $caso->asignado_a)
                    ->map(fn (Profesional $p): array => [
                        'id' => $p->user_id,
                        'nombre' => $p->user->name,
                        'abiertos' => $profesionales->casosAbiertos($p->user),
                        'limite' => $p->limite_casos,
                    ])
                    ->sortBy('nombre')->values()->all()
                : [],
            // Destinos a los que se puede derivar (nacionales y los de la comuna del usuario).
            // Solo se calculan si el profesional puede gestionar el caso.
            'destinos' => $request->user('web')->can('update', $caso)
                ? $derivacion->destinosSugeridos($caso)
                    ->map(fn (DestinoDerivacion $destino): array => [
                        'id' => $destino->id,
                        'nombre' => $destino->nombre,
                        'telefono' => $destino->telefono,
                    ])
                    ->values()
                    ->all()
                : [],
        ]);
    }
}
