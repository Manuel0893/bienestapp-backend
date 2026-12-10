<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ConsultarIdentidadRequest;
use App\Models\Caso;
use App\Services\RegistroUsuarioService;
use DomainException;
use Illuminate\Http\JsonResponse;

/**
 * Protocolo de emergencia: revela la identidad real de una persona en un caso rojo.
 *
 * Responde JSON y no una página de Inertia: así los datos personales viajan solo en esta
 * respuesta, sin guardarse en la sesión ni en las props de la página, y no se cachean.
 */
class CasoIdentidadController extends Controller
{
    public function __construct(private RegistroUsuarioService $usuarios) {}

    /**
     * Devuelve nombre, RUT y teléfono. Un rechazo del servicio (p. ej. sin consentimiento)
     * se responde con 422 y el mismo formato de errores que la validación.
     */
    public function store(ConsultarIdentidadRequest $request, Caso $caso): JsonResponse
    {
        try {
            $identidad = $this->usuarios->consultarIdentidadEnEmergencia(
                $caso,
                $request->user('web'),
                $request->validated('motivo'),
            );
        } catch (DomainException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['accion' => [$e->getMessage()]],
            ], 422);
        }

        // Los campos están en `$hidden` del modelo, por eso se arman a mano.
        return response()->json([
            'nombre_completo' => $identidad->nombre_completo,
            'rut' => $identidad->rut,
            'telefono' => $identidad->telefono,
        ])->header('Cache-Control', 'no-store, private');
    }
}
