<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\AbrirAccesoExcepcionalRequest;
use App\Services\AccesoExcepcionalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Abre y cierra el acceso de solo lectura de un administrador a los casos (ver AccesoExcepcionalService).
 */
class AccesoExcepcionalController extends Controller
{
    public function __construct(private AccesoExcepcionalService $accesos) {}

    public function store(AbrirAccesoExcepcionalRequest $request): RedirectResponse
    {
        try {
            $this->accesos->abrir($request->user('web'), $request->validated('motivo'));
        } catch (DomainException $e) {
            return back()->withErrors(['motivo' => $e->getMessage()]);
        }

        return redirect()->route('panel.casos.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user('web')->esAdministrador(), 403);

        $this->accesos->cerrar($request->user('web'));

        return redirect()->route('dashboard');
    }
}
