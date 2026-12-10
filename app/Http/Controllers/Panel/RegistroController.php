<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoCheckIn;
use App\Http\Controllers\Controller;
use App\Models\Caso;
use App\Services\RegistroPanelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Módulo «Registro»: lo que las personas marcan a diario en la app y su estado de la semana.
 * Lo ve cualquier profesional con ficha validada (misma regla que la bandeja de casos).
 */
class RegistroController extends Controller
{
    public function index(Request $request, RegistroPanelService $registro): Response
    {
        Gate::authorize('viewAny', Caso::class);

        // El registro por persona es del equipo profesional: el acceso excepcional de un administrador no lo incluye.
        abort_unless($request->user('web')->profesional !== null, 403);

        return Inertia::render('panel/registro/index', [
            ...$registro->listado($request->user('web')),
            'estados' => array_map(
                fn (EstadoCheckIn $estado): array => ['valor' => $estado->value, 'etiqueta' => $estado->etiqueta()],
                EstadoCheckIn::cases(),
            ),
        ]);
    }
}
