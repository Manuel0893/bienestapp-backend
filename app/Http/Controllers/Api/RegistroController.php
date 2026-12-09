<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\RegistrarAppRequest;
use App\Http\Requests\Api\SolicitarOtpRequest;
use App\Services\OtpService;
use App\Services\RegistroUsuarioService;
use Illuminate\Http\JsonResponse;

/**
 * Alta de usuarios de la app: primero se pide un código al correo, luego se registra con él.
 */
class RegistroController extends Controller
{
    /**
     * Envía el código de registro. Responde igual si el correo ya existe (no se envía nada).
     */
    public function solicitar(SolicitarOtpRequest $request, OtpService $otp): JsonResponse
    {
        $otp->solicitarParaRegistro($request->validated('correo'));

        return response()->json(['mensaje' => 'Si el correo puede registrarse, recibirás un código.'], 202);
    }

    /**
     * Crea la cuenta y deja la sesión iniciada.
     */
    public function store(RegistrarAppRequest $request, RegistroUsuarioService $registro): JsonResponse
    {
        $resultado = $registro->registrarDesdeApp($request->validated());

        if ($resultado === null) {
            return response()->json(['mensaje' => 'No se pudo completar el registro. Revisa el código o inicia sesión.'], 422);
        }

        return response()->json([
            'token' => $resultado['token'],
            'tipo' => 'Bearer',
            'dispositivo_nuevo' => $resultado['dispositivo_nuevo'],
        ], 201);
    }
}
