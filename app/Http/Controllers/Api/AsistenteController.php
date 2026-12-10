<?php

namespace App\Http\Controllers\Api;

use App\Enums\ModalidadAtencion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EnviarMensajeAsistenteRequest;
use App\Http\Requests\Api\SolicitarProfesionalRequest;
use App\Http\Resources\MensajeIaResource;
use App\Models\DestinoDerivacion;
use App\Services\AsistenteService;
use App\Services\DerivacionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Chat de apoyo con la IA. Controlador delgado: las reglas viven en `AsistenteService`.
 */
class AsistenteController extends Controller
{
    /**
     * Conversación de hoy y si la persona puede escribir ahora (y si no, por qué).
     */
    public function show(Request $request, AsistenteService $asistente): JsonResponse
    {
        return $this->estado($request, $asistente);
    }

    /**
     * La IA abre la conversación tras el check-in de hoy (si corresponde) y devuelve el estado actualizado.
     * Si la IA falla, igual responde con el estado: la persona puede escribir.
     */
    public function iniciar(Request $request, AsistenteService $asistente): JsonResponse
    {
        if ($asistente->noDisponible($request->user('app')) === null) {
            $asistente->iniciar($request->user('app'));
        }

        return $this->estado($request, $asistente);
    }

    private function estado(Request $request, AsistenteService $asistente): JsonResponse
    {
        $usuario = $request->user('app');
        $bloqueo = $asistente->noDisponible($usuario);

        return response()->json([
            'data' => [
                'disponible' => $bloqueo === null,
                'motivo' => $bloqueo['codigo'] ?? null,
                'mensaje' => $bloqueo['mensaje'] ?? null,
                'puede_iniciar' => $bloqueo === null && $asistente->puedeIniciar($usuario),
                'ofrecer_profesional' => $asistente->ofrecerProfesional($usuario),
                'maximo_caracteres' => (int) config('asistente.chat.maximo_caracteres'),
                'mensajes' => MensajeIaResource::collection($asistente->mensajesDeHoy($usuario))->resolve($request),
            ],
        ]);
    }

    /**
     * Envía un mensaje y devuelve la respuesta. Si la IA falla, 503 y no se guarda nada.
     */
    public function enviar(EnviarMensajeAsistenteRequest $request, AsistenteService $asistente, DerivacionService $derivacion): JsonResponse
    {
        $usuario = $request->user('app');
        $bloqueo = $asistente->noDisponible($usuario);

        if ($bloqueo !== null) {
            return response()->json(['mensaje' => $bloqueo['mensaje'], 'motivo' => $bloqueo['codigo']], 403);
        }

        $resultado = $asistente->enviar($usuario, $request->validated('mensaje'));

        if ($resultado === null) {
            return response()->json([
                'mensaje' => 'El asistente no pudo responder ahora. Inténtalo de nuevo en un momento. Si necesitas ayuda, usa el botón «Necesito ayuda».',
            ], 503);
        }

        return response()->json([
            'data' => [
                'usuario' => (new MensajeIaResource($resultado['usuario']))->resolve($request),
                'asistente' => (new MensajeIaResource($resultado['asistente']))->resolve($request),
                'ofrecer_profesional' => $resultado['asistente']->ofrecer_profesional,
                'riesgo' => $resultado['riesgo'],
                // Ante una señal de riesgo se entregan los números a los que puede llamar ahora.
                'recursos' => $resultado['riesgo']
                    ? $derivacion->destinosParaUsuario($usuario)
                        ->map(fn (DestinoDerivacion $destino): array => [
                            'nombre' => $destino->nombre,
                            'tipo' => $destino->tipo->value,
                            'telefono' => $destino->telefono,
                        ])->values()
                    : [],
            ],
        ], 201);
    }

    /**
     * La persona pide hablar con un profesional (en línea o presencial).
     */
    public function solicitarProfesional(SolicitarProfesionalRequest $request, AsistenteService $asistente): JsonResponse
    {
        $modalidad = $request->enum('modalidad', ModalidadAtencion::class);

        try {
            $asistente->solicitarProfesional($request->user('app'), $modalidad);
        } catch (DomainException $error) {
            return response()->json(['mensaje' => $error->getMessage()], 403);
        }

        return response()->json([
            'registrada' => true,
            'mensaje' => $modalidad === ModalidadAtencion::EnLinea
                ? 'Avisamos al equipo que quieres hablar con un profesional. Alguien revisará tu solicitud.'
                : 'Avisamos al equipo que quieres atención presencial en tu lugar de trabajo. Alguien revisará tu solicitud.',
        ], 201);
    }
}
