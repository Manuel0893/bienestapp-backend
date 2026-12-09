<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pepper (clave secreta del HMAC)
    |--------------------------------------------------------------------------
    | Se usa para hashear teléfonos, códigos e identificadores de dispositivo.
    | Vive en el .env, nunca en el repositorio ni en la base de datos.
    */
    'pepper' => env('OTP_PEPPER'),

    // Cantidad de dígitos del código OTP.
    'longitud' => 6,

    // Minutos de vida de un código antes de expirar.
    'expira_minutos' => 5,

    // Intentos fallidos permitidos por código antes de invalidarlo.
    'max_intentos' => 5,

    // Límites de solicitud de código: por correo (ventana de `minutos_correo`) y por IP (por hora).
    'solicitudes_por_correo' => 3,
    'minutos_correo' => 10,
    'solicitudes_por_ip' => 10,

    // Límite de verificaciones por correo (ventana de 15 minutos) y por IP (por hora).
    'verificaciones_por_correo' => 10,
    'verificaciones_por_ip' => 30,
];
