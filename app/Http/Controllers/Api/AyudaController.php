<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DestinoDerivacion;
use App\Services\AyudaService;
use App\Services\DerivacionService;
use App\Services\TriajeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Botón de ayuda inmediata (dentro de la jornada laboral, con un caso abierto o si su profesional la habilitó). Abre (o escala a rojo) el caso de la persona y, en la misma respuesta,
 * le entrega los números a los que puede llamar ahora. Lo segundo no depende de lo primero:
 * si el registro del caso falla, igual recibe los teléfonos y se le dice la verdad.
 */
class AyudaController extends Controller
{
    public function __invoke(Request $request, TriajeService $triaje, DerivacionService $derivacion, AyudaService $disponibilidad): JsonResponse
    {
        $usuario = $request->user('app');

        // En esta etapa el seguimiento cubre solo la jornada laboral de la persona (config `seguimiento`): fuera de ella este canal no está
        // disponible y no se abre ningún caso. Se le dice con claridad y se le indica la línea de emergencia.
        if (! $disponibilidad->estaDisponible($usuario)) {
            return response()->json([
                'disponible' => false,
                'registrada' => false,
                'mensaje' => 'Este canal solo funciona dentro de tu jornada laboral. Si necesitas apoyo fuera de ella, comunícate con tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST).',
            ], 403);
        }

        try {
            $triaje->solicitarAyuda($usuario);
            $registrada = true;
        } catch (Throwable $error) {
            // `report` deja el error en los logs sin interrumpir la respuesta.
            report($error);
            $registrada = false;
        }

        return response()->json([
            'disponible' => true,
            'registrada' => $registrada,
            'mensaje' => $registrada
                ? 'Avisamos al equipo. Mientras tanto, puedes comunicarte con estas instituciones.'
                : 'No pudimos avisar al equipo. Por favor comunícate ahora con una de estas instituciones.',
            'recursos' => $derivacion->destinosParaUsuario($usuario)
                ->map(fn (DestinoDerivacion $destino): array => [
                    'nombre' => $destino->nombre,
                    'tipo' => $destino->tipo->value,
                    'telefono' => $destino->telefono,
                ])
                ->values(),
        ]);
    }
}
