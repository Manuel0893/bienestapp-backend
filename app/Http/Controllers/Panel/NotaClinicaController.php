<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\StoreNotaClinicaRequest;
use App\Models\Caso;
use App\Services\CasoService;
use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Notas clínicas de un caso. Controlador delgado: la lógica está en CasoService.
 */
class NotaClinicaController extends Controller
{
    public function __construct(private CasoService $casos) {}

    /**
     * Guarda una nota nueva (se cifra en el modelo) en el caso del profesional asignado.
     */
    public function store(StoreNotaClinicaRequest $request, Caso $caso): RedirectResponse
    {
        try {
            $this->casos->agregarNota($caso, $request->user('web'), $request->validated('contenido'));
        } catch (DomainException $e) {
            return back()->withErrors(['accion' => $e->getMessage()]);
        }

        return back();
    }
}
