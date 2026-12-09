<?php

use Illuminate\Support\Facades\Schedule;

// Tareas programadas. En producción hace falta UN cron que ejecute cada minuto:
//   * * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
// En desarrollo: `php artisan schedule:work`. La zona horaria es la de `APP_TIMEZONE`.

// Cierra el día: marca como omitido a quien no hizo su check-in. Corre justo antes de medianoche,
// porque "hoy" (el día del check-in) se calcula en la zona horaria de la app.
Schedule::command('checkins:registrar-omitidos')
    ->dailyAt('23:55')
    ->withoutOverlapping()
    ->onOneServer();

// Limpieza diaria de madrugada: códigos OTP viejos y tokens de acceso expirados.
Schedule::command('otp:limpiar')->dailyAt('03:00')->onOneServer();
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('03:10')->onOneServer();
