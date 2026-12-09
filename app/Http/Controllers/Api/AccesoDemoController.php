<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Acceso de demostración con usuario y contraseña, SOLO para desarrollo (entornos `local` y `testing`).
 * Existe para probar la app móvil sin esperar un código por correo. En producción responde 404 aunque el interruptor
 * `ACCESO_DEMO` esté activo, y solo admite los usuarios listados en `config/seguimiento.php`.
 */
class AccesoDemoController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless(
            config('seguimiento.acceso_demo.habilitado') && app()->environment(['local', 'testing']),
            404,
        );

        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
            'dispositivo_id' => ['required', 'string', 'max:100'],
            'dispositivo_nombre' => ['required', 'string', 'max:100'],
        ]);

        $clave = config('seguimiento.acceso_demo.usuarios')[$datos['usuario']] ?? null;
        $appUser = $clave === null ? null : AppUser::query()->where('alias', $datos['usuario'])->first();

        // Mismo mensaje para "usuario inexistente" y "contraseña incorrecta".
        if ($appUser === null || ! hash_equals((string) $clave, $datos['password'])) {
            return response()->json(['mensaje' => 'Usuario o contraseña incorrectos.'], 422);
        }

        // Se resuelve aquí y no en la firma del método para responder 404 antes de construir nada más.
        $sesion = app(OtpService::class)->iniciarSesion($appUser, $datos['dispositivo_id'], $datos['dispositivo_nombre']);

        return response()->json(['token' => $sesion['token'], 'tipo' => 'Bearer', 'dispositivo_nuevo' => $sesion['dispositivo_nuevo']]);
    }
}
