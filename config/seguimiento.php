<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Alcance del seguimiento
    |--------------------------------------------------------------------------
    | El seguimiento solo cubre lo laboral. En esta etapa el botón de ayuda de la app no está
    | disponible fuera de la jornada laboral de la persona. Poner AYUDA_SOLO_EN_JORNADA=false en el
    | .env lo habilita a toda hora, sin cambiar código, cuando se decida ampliar el alcance.
    */
    'ayuda_solo_en_jornada' => (bool) env('AYUDA_SOLO_EN_JORNADA', true),

    /*
    | Fuera de la jornada, el botón de ayuda igual funciona si la persona tiene un caso abierto o si su
    | profesional asignado lo habilita a mano. Horas que puede elegir el profesional (la primera es la sugerida);
    | se cambian con AYUDA_HORAS_HABILITACION="4,24,72".
    */
    'ayuda_horas_habilitacion' => array_map(
        'intval',
        explode(',', (string) env('AYUDA_HORAS_HABILITACION', '4,24,72')),
    ),

    /*
    |--------------------------------------------------------------------------
    | Triaje: cuándo se abre un caso amarillo
    |--------------------------------------------------------------------------
    | Se abre cuando la persona marca «mal» (o un estado negativo) en `amarillo_dias_mal` días distintos dentro de
    | los últimos `amarillo_ventana_dias` días (hoy incluido), aunque no sean seguidos. Valores provisionales:
    | los define el equipo psicológico. Se cambian con TRIAJE_AMARILLO_DIAS_MAL y TRIAJE_AMARILLO_VENTANA_DIAS.
    */
    'triaje' => [
        'amarillo_dias_mal' => (int) env('TRIAJE_AMARILLO_DIAS_MAL', 3),
        'amarillo_ventana_dias' => (int) env('TRIAJE_AMARILLO_VENTANA_DIAS', 7),
        // Regla opcional: este número de días «mal» SEGUIDOS (de seguimiento, sin contar los no laborales) abre un
        // amarillo aunque la regla anterior no se cumpla. 0 = desactivada. Se cambia con TRIAJE_AMARILLO_DIAS_SEGUIDOS.
        'amarillo_dias_seguidos' => (int) env('TRIAJE_AMARILLO_DIAS_SEGUIDOS', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Acceso de demostración (solo desarrollo)
    |--------------------------------------------------------------------------
    | Permite entrar a la app con usuario y contraseña para probarla sin recibir un SMS. Solo funciona en
    | los entornos `local` y `testing`: en producción la ruta responde 404 aunque esté activado.
    | Usuarios permitidos: alias del perfil => contraseña (datos ficticios de prueba).
    */
    'acceso_demo' => [
        'habilitado' => (bool) env('ACCESO_DEMO', false),
        'usuarios' => ['usuario1' => env('ACCESO_DEMO_PASSWORD', 'password')],
    ],
];
