<?php

use App\Http\Controllers\Api\AccesoDemoController;
use App\Http\Controllers\Api\AsistenteController;
use App\Http\Controllers\Api\AyudaController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\ConsentimientoController;
use App\Http\Controllers\Api\CuentaController;
use App\Http\Controllers\Api\OrganizacionController;
use App\Http\Controllers\Api\OtpController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\RegistroController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas de la app móvil, versionadas: todas viven bajo `/api/v1`. Un cambio incompatible se publica como `/api/v2`
// sin romper las apps ya instaladas.
// Rutas de la app móvil. `auth:app` usa el guard definido en config/auth.php
// (token Sanctum + modelo AppUser). Los controladores irán en App\Http\Controllers\Api.
// Login por OTP (rutas públicas, con límites de intentos por teléfono e IP).
Route::prefix('v1')->group(function () {
    Route::post('/otp/solicitar', [OtpController::class, 'solicitar'])->middleware('throttle:otp-solicitar')->name('api.otp.solicitar');
    Route::post('/otp/verificar', [OtpController::class, 'verificar'])->middleware('throttle:otp-verificar')->name('api.otp.verificar');

    // Registro: pide un código al teléfono y luego crea la cuenta con él (mismos límites que el login).
    // Acceso de demostración con usuario y contraseña (solo local/testing; en producción responde 404).
    Route::post('/demo/login', AccesoDemoController::class)->middleware('throttle:10,1')->name('api.demo.login');

    Route::post('/registro/solicitar', [RegistroController::class, 'solicitar'])->middleware('throttle:otp-solicitar')->name('api.registro.solicitar');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:otp-verificar')->name('api.registro.store');

    // Verificar el código de invitación de una organización antes de registrarse (límite estricto: evita adivinar códigos).
    Route::post('/organizaciones/verificar', [OrganizacionController::class, 'verificar'])->middleware('throttle:10,1')->name('api.organizaciones.verificar');

    // Listas para los formularios (comunas, rubros, etc.): públicas y sin datos personales.
    Route::get('/catalogos', CatalogoController::class)->middleware('throttle:60,1')->name('api.catalogos');

    Route::middleware('auth:app')->group(function () {
        Route::get('/perfil', [PerfilController::class, 'show'])->name('api.perfil.show');
        Route::patch('/perfil', [PerfilController::class, 'update'])->name('api.perfil.update');

        Route::get('/check-ins', [CheckInController::class, 'index'])->name('api.check-ins.index');
        Route::get('/check-ins/hoy', [CheckInController::class, 'hoy'])->name('api.check-ins.hoy');
        Route::post('/check-ins', [CheckInController::class, 'store'])->name('api.check-ins.store');

        Route::get('/asistente', [AsistenteController::class, 'show'])->name('api.asistente.show');
        Route::post('/asistente/iniciar', [AsistenteController::class, 'iniciar'])->middleware('throttle:10,1')->name('api.asistente.iniciar');
        Route::post('/asistente/mensajes', [AsistenteController::class, 'enviar'])->middleware('throttle:20,1')->name('api.asistente.enviar');
        Route::post('/asistente/profesional', [AsistenteController::class, 'solicitarProfesional'])->middleware('throttle:5,10')->name('api.asistente.profesional');

        Route::get('/consentimientos', [ConsentimientoController::class, 'index'])->name('api.consentimientos.index');
        Route::put('/consentimientos/{codigo}', [ConsentimientoController::class, 'update'])->name('api.consentimientos.update');
        Route::delete('/consentimientos/{codigo}', [ConsentimientoController::class, 'destroy'])->name('api.consentimientos.destroy');

        // Ayuda inmediata: límite generoso por usuario (frena toques repetidos, no una emergencia real).
        Route::post('/ayuda', AyudaController::class)->middleware('throttle:20,60')->name('api.ayuda');

        // Eliminar la cuenta: primero se pide un código SMS y luego se confirma con él.
        Route::post('/cuenta/eliminacion/codigo', [CuentaController::class, 'solicitarCodigo'])->middleware('throttle:3,10')->name('api.cuenta.codigo');
        Route::delete('/cuenta', [CuentaController::class, 'destroy'])->middleware('throttle:5,10')->name('api.cuenta.destroy');

        Route::post('/salir', [OtpController::class, 'salir'])->name('api.salir');

        // Ruta de verificación: devuelve solo datos no sensibles (nunca id ni codigo_interno).
        Route::get('/yo', fn (Request $request) => $request->user()->only(['alias', 'rango_edad']));
    });
});
