<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EliminarCuentaRequest;
use App\Services\EliminacionCuentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Eliminación de la cuenta del usuario autenticado, confirmada con un código SMS.
 */
class CuentaController extends Controller
{
    /**
     * Envía el código de confirmación al correo de la persona.
     */
    public function solicitarCodigo(Request $request, EliminacionCuentaService $cuentas): JsonResponse
    {
        $cuentas->solicitarCodigo($request->user('app'));

        return response()->json(['mensaje' => 'Te enviamos un código por correo para confirmar.'], 202);
    }

    /**
     * Elimina (oculta) la cuenta. Un código incorrecto o vencido da 422 y no toca nada.
     */
    public function destroy(EliminarCuentaRequest $request, EliminacionCuentaService $cuentas): JsonResponse
    {
        if (! $cuentas->eliminar($request->user('app'), $request->validated('codigo'))) {
            return response()->json(['mensaje' => 'Código inválido o vencido.'], 422);
        }

        return response()->json(['mensaje' => 'Tu cuenta fue eliminada.']);
    }
}
