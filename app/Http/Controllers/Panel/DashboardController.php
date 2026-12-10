<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Resources\CasoResource;
use App\Models\Caso;
use App\Services\AccesoExcepcionalService;
use App\Services\EstadisticasPanelService;
use App\Services\ResumenPanelService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pantalla de inicio del panel. Quien no tiene ficha profesional ve la página sin cifras.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ResumenPanelService $resumen, EstadisticasPanelService $estadisticas, AccesoExcepcionalService $accesos): Response
    {
        $usuario = $request->user('web');
        $profesional = $usuario->profesional;

        if ($profesional === null) {
            return Inertia::render('dashboard', [
                'resumen' => null,
                'es_supervisor' => false,
                'es_administrador' => $usuario->esAdministrador(),
                // Solo el administrador ve esto: si tiene un acceso excepcional abierto y cuándo vence.
                'acceso_excepcional' => $usuario->esAdministrador() ? [
                    'vence_at' => $accesos->vigente($usuario)?->vence_at->toIso8601String(),
                    'minutos' => (int) config('panel.acceso_excepcional_minutos'),
                ] : null,
            ]);
        }

        $esSupervisor = $usuario->can('verEquipo', Caso::class);

        return Inertia::render('dashboard', [
            'es_supervisor' => $esSupervisor,
            // Props diferidas: la página carga primero y estas llegan después (el front muestra esqueletos).
            // Solo los supervisores las reciben; para el resto la clave no existe.
            ...($esSupervisor ? [
                'equipo' => Inertia::defer(fn (): array => $estadisticas->equipo(), 'supervisor'),
                'estadisticas' => Inertia::defer(fn (): array => $estadisticas->estadisticas(), 'supervisor'),
            ] : []),
            'resumen' => $resumen->resumen($usuario, $profesional),
            // `espera_critica` marca los casos sin tomar que ya esperaron más de lo tolerable.
            'por_atender' => $resumen->porAtender()->map(fn (Caso $caso): array => [
                ...(new CasoResource($caso))->resolve($request),
                'espera_critica' => $resumen->esEsperaCritica($caso),
            ])->all(),
            'mis_casos' => CasoResource::collection($resumen->misCasosRecientes($usuario))->resolve($request),
            'requieren_accion' => $resumen->requierenAccion($usuario)->map(fn (Caso $caso): array => [
                ...(new CasoResource($caso))->resolve($request),
                'ultima_actividad_at' => $caso->ultima_actividad->toIso8601String(),
            ])->all(),
        ]);
    }
}
