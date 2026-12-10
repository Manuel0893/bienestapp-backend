<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Umbrales del dashboard
    |--------------------------------------------------------------------------
    | Valores iniciales: ajustarlos según lo que defina el equipo psicológico.
    */

    // Minutos que puede esperar un caso sin asignar antes de marcarse como crítico, según su nivel.
    'espera_critica_minutos' => [
        'rojo' => 15,
        'amarillo' => 240,
    ],

    // Días sin actividad (evento o nota) tras los cuales un caso asignado "pide acción".
    'dias_sin_actividad' => 3,

    // Ventana (en días) de las estadísticas del equipo: primer contacto, derivaciones y cierres.
    'estadisticas_dias' => 30,

    // Semanas que muestra el gráfico de casos nuevos.
    'estadisticas_semanas' => 8,

    // El módulo «Registro» solo muestra a quienes dieron el permiso «compartir con el profesional».
    // Ponlo en false (PANEL_REGISTRO_REQUIERE_CONSENTIMIENTO=false) solo si el equipo legal lo autoriza.
    'registro_requiere_consentimiento' => (bool) env('PANEL_REGISTRO_REQUIERE_CONSENTIMIENTO', true),

    // El profesional asignado puede consultar la identidad (con consentimiento) también en casos amarillos.
    // Ponlo en false (PANEL_IDENTIDAD_EN_AMARILLO=false) para limitarlo solo a casos rojos.
    'identidad_en_amarillo' => (bool) env('PANEL_IDENTIDAD_EN_AMARILLO', true),

    /*
    |--------------------------------------------------------------------------
    | Acceso excepcional de un administrador a los casos
    |--------------------------------------------------------------------------
    | El administrador no ve casos por defecto. Puede abrir un acceso de solo lectura indicando un
    | motivo; dura estos minutos y queda en la auditoría.
    */
    'acceso_excepcional_minutos' => (int) env('PANEL_ACCESO_EXCEPCIONAL_MINUTOS', 60),

    /*
    |--------------------------------------------------------------------------
    | Registro público de cuentas
    |--------------------------------------------------------------------------
    | Está cerrado por defecto: las cuentas de profesionales se crean con
    | `php artisan panel:crear-profesional`, que además valida su ficha.
    | Ábrelo (PANEL_REGISTRO_ABIERTO=true) solo en desarrollo.
    */
    'registro_abierto' => (bool) env('PANEL_REGISTRO_ABIERTO', false),

];
