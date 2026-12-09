<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Período del piloto (para las métricas de seguimiento)
    |--------------------------------------------------------------------------
    | `inicio` es la fecha en que empieza el período de prueba (formato AAAA-MM-DD); si se deja vacío,
    | las métricas miran los últimos `dias` días hasta hoy. `dias` es la duración: mínimo 7 (una semana).
    | La pantalla de métricas usa este período por defecto; quien consulta puede cambiarlo a mano.
    */
    'inicio' => env('PILOTO_INICIO'),

    'dias' => (int) env('PILOTO_DIAS', 84),

    /*
    |--------------------------------------------------------------------------
    | Reconocimiento por días sin problemas
    |--------------------------------------------------------------------------
    | Cada vez que la persona suma esta cantidad de días seguidos respondiendo «bien», la app le muestra un
    | mensaje de reconocimiento (a los 7, a los 14, a los 21...). Mínimo 3.
    */
    'reconocimiento_dias' => (int) env('RECONOCIMIENTO_DIAS', 7),

];
