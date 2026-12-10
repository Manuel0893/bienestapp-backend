<?php

namespace App\Http\Controllers\Panel;

use App\Enums\DestinatarioLlamada;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RegistrarLlamadaRequest;
use App\Models\Caso;
use App\Services\CasoService;
use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Constancia de las llamadas que se hacen en un caso rojo (a quién se llamó y qué ocurrió).
 */
class LlamadaCasoController extends Controller
{
    public function store(RegistrarLlamadaRequest $request, Caso $caso, CasoService $casos): RedirectResponse
    {
        try {
            $casos->registrarLlamada(
                $caso,
                $request->user('web'),
                DestinatarioLlamada::from($request->validated('destinatario')),
                $request->validated('detalle'),
            );
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back();
    }
}
