<?php

namespace App\Http\Controllers\Panel;

use App\Enums\EstadoRevisionOrientacion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RevisarOrientacionRequest;
use App\Models\OrientacionIa;
use App\Services\OrientacionService;
use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Revisión de las orientaciones de la IA por el profesional asignado.
 */
class OrientacionIaController extends Controller
{
    public function revisar(RevisarOrientacionRequest $request, OrientacionIa $orientacion, OrientacionService $orientaciones): RedirectResponse
    {
        try {
            $orientaciones->revisar(
                $orientacion,
                $request->user('web'),
                EstadoRevisionOrientacion::from($request->validated('decision')),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back();
    }
}
