<?php

use App\Http\Controllers\Panel\AccesoExcepcionalController;
use App\Http\Controllers\Panel\AuditoriaController;
use App\Http\Controllers\Panel\CasoAccionController;
use App\Http\Controllers\Panel\CasoController;
use App\Http\Controllers\Panel\CasoIdentidadController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\LlamadaCasoController;
use App\Http\Controllers\Panel\MetricasPilotoController;
use App\Http\Controllers\Panel\NotaClinicaController;
use App\Http\Controllers\Panel\OrientacionIaController;
use App\Http\Controllers\Panel\RegistroController;
use App\Http\Controllers\Panel\TurnoController;
use App\Http\Controllers\Panel\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', 'dos-factores'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Panel de profesionales: la autorización (ficha profesional) la aplican la política y el request.
    Route::prefix('panel')->name('panel.')->group(function () {
        Route::get('turnos', [TurnoController::class, 'index'])->name('turnos.index');
        Route::post('turnos', [TurnoController::class, 'store'])->name('turnos.store');
        Route::put('turnos/{turno}', [TurnoController::class, 'update'])->name('turnos.update');
        Route::delete('turnos/{turno}', [TurnoController::class, 'destroy'])->name('turnos.destroy');
        Route::get('metricas', [MetricasPilotoController::class, 'index'])->name('metricas.index');
        Route::get('metricas/datos', [MetricasPilotoController::class, 'datosCrudos'])->name('metricas.datos');
        Route::get('metricas/datos.csv', [MetricasPilotoController::class, 'csv'])->name('metricas.csv');
        Route::get('registro', [RegistroController::class, 'index'])->name('registro.index');
        Route::get('casos', [CasoController::class, 'index'])->name('casos.index');
        Route::get('casos/{caso}', [CasoController::class, 'show'])->name('casos.show');

        // Acciones sobre un caso (cada una la autoriza su Form Request o la política).
        Route::post('casos/{caso}/tomar', [CasoAccionController::class, 'tomar'])->name('casos.tomar');
        Route::post('casos/{caso}/devolver', [CasoAccionController::class, 'devolver'])->name('casos.devolver');
        Route::post('casos/{caso}/reclasificar', [CasoAccionController::class, 'reclasificar'])->name('casos.reclasificar');
        Route::post('casos/{caso}/derivar', [CasoAccionController::class, 'derivar'])->name('casos.derivar');
        Route::post('casos/{caso}/identidad', [CasoIdentidadController::class, 'store'])->name('casos.identidad');
        Route::post('casos/{caso}/seguimiento', [CasoAccionController::class, 'seguimiento'])->name('casos.seguimiento');
        Route::post('casos/{caso}/llamadas', [LlamadaCasoController::class, 'store'])->name('casos.llamadas.store');
        Route::post('casos/{caso}/reabrir', [CasoAccionController::class, 'reabrir'])->name('casos.reabrir');
        Route::post('casos/{caso}/reasignar', [CasoAccionController::class, 'reasignar'])->name('casos.reasignar');
        Route::post('casos/{caso}/habilitar-ayuda', [CasoAccionController::class, 'habilitarAyuda'])->name('casos.habilitar-ayuda');
        Route::post('casos/{caso}/cerrar', [CasoAccionController::class, 'cerrar'])->name('casos.cerrar');
        Route::post('orientaciones/{orientacion}/revision', [OrientacionIaController::class, 'revisar'])->name('orientaciones.revision');
        Route::post('casos/{caso}/notas', [NotaClinicaController::class, 'store'])->name('casos.notas.store');

        // Administración de cuentas: solo administradores (que no tienen acceso a los casos).
        Route::middleware('administrador')->group(function () {
            Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
            Route::post('usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
            Route::post('usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
            Route::post('usuarios/{usuario}/reactivar', [UsuarioController::class, 'reactivar'])->name('usuarios.reactivar');
            Route::post('usuarios/{usuario}/supervisor', [UsuarioController::class, 'otorgarSupervisor'])->name('usuarios.supervisor.otorgar');
            Route::delete('usuarios/{usuario}/supervisor', [UsuarioController::class, 'retirarSupervisor'])->name('usuarios.supervisor.retirar');
            Route::post('usuarios/{usuario}/restablecer-2fa', [UsuarioController::class, 'restablecerDosFactores'])->name('usuarios.restablecer-2fa');
            Route::post('usuarios/{usuario}/reenviar-invitacion', [UsuarioController::class, 'reenviarInvitacion'])->name('usuarios.reenviar-invitacion');
            Route::post('acceso-excepcional', [AccesoExcepcionalController::class, 'store'])->name('acceso-excepcional.store');
            Route::delete('acceso-excepcional', [AccesoExcepcionalController::class, 'destroy'])->name('acceso-excepcional.destroy');
            Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        });
    });
});

require __DIR__.'/settings.php';
