<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SolicitarOtpRequest;
use App\Http\Requests\Api\VerificarOtpRequest;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Login de la app móvil por OTP. Los límites de intentos están en las rutas (throttle).
 */
class OtpController extends Controller
{
    /**
     * Pide un código. La respuesta es siempre la misma, exista o no el correo.
     */
    public function solicitar(SolicitarOtpRequest $request, OtpService $otp): JsonResponse
    {
        $otp->solicitar($request->validated('correo'));

        return response()->json(['mensaje' => 'Si el correo está registrado, recibirás un código.'], 202);
    }

    /**
     * Canjea el código por un token. Todos los fallos dan el mismo mensaje.
     */
    public function verificar(VerificarOtpRequest $request, OtpService $otp): JsonResponse
    {
        $resultado = $otp->verificar(
            $request->validated('correo'),
            $request->validated('codigo'),
            $request->validated('dispositivo_id'),
            $request->validated('dispositivo_nombre'),
        );

        if ($resultado === null) {
            return response()->json(['mensaje' => 'Código inválido o vencido.'], 422);
        }

        return response()->json([
            'token' => $resultado['token'],
            'tipo' => 'Bearer',
            'dispositivo_nuevo' => $resultado['dispositivo_nuevo'],
        ]);
    }

    /**
     * Cierra sesión: revoca solo el token con el que se hizo la petición.
     */
    public function salir(Request $request): JsonResponse
    {
        $request->user('app')->currentAccessToken()->delete();

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }
}
