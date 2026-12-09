# Acceso por código de un solo uso (app móvil)

La persona inicia sesión con su correo electrónico y un código de un solo uso que le llega por correo.
No hay SMS. El sistema es **pseudónimo, no anónimo** (Ley 21.719): el correo vive cifrado en `identidades`,
separado de `app_users`, y se unen solo por `codigo_interno`. El teléfono, el nombre y el RUT son datos obligatorios al registrarse y solo sirven
para que un profesional llame en una emergencia; no se usan para ingresar.

## Flujo

1. `POST /api/v1/otp/solicitar` `{ correo }` → siempre `202` con el mismo mensaje, exista o no el correo.
2. Si el correo está registrado: se invalidan los códigos anteriores, se genera uno nuevo y se envía por correo
   (`CodigoAccesoMail`, por la cola y cifrado: el código no queda en claro en la tabla `jobs`).
3. `POST /api/v1/otp/verificar` `{ correo, codigo, dispositivo_id, dispositivo_nombre }`
   → `200 { token, tipo: "Bearer", dispositivo_nuevo }` o `422 { mensaje }`.
4. El token (Sanctum, guard `app`) se envía como `Authorization: Bearer ...`. Expira según `SANCTUM_EXPIRATION` (90 días).
5. `POST /api/v1/salir` (autenticado) revoca solo el token usado.

El registro (`/registro/solicitar` y `/registro`) y la eliminación de cuenta usan el mismo código.

## Reglas de seguridad

| Regla                                                                       | Dónde                                                 |
| --------------------------------------------------------------------------- | ----------------------------------------------------- |
| Código de 6 dígitos (`random_int`), vence en 5 minutos                      | `config/otp.php`, `OtpService`                        |
| Correo y código se guardan solo como HMAC-SHA256 con `OTP_PEPPER`           | `Identidad::hashDeCorreo`, `OtpService::hashDeCodigo` |
| El correo se normaliza (minúsculas, sin espacios) antes de calcular el hash | `Identidad::correoNormalizado`                        |
| El hash del código va ligado al correo (`correo_hash\|codigo`)              | `OtpService::hashDeCodigo`                            |
| Máximo 5 intentos fallidos por código; luego no sirve ni el correcto        | `OtpService::consumirCodigo`                          |
| Un código se usa una sola vez; pedir otro invalida el anterior              | `OtpService`                                          |
| Respuestas idénticas para correo desconocido y para cualquier fallo         | `OtpController`                                       |
| El envío va por la cola: la respuesta tarda lo mismo exista o no la cuenta  | `CodigoAccesoMail` (`ShouldQueue`)                    |
| Comparación en tiempo constante y fila bloqueada contra carreras            | `hash_equals`, `lockForUpdate`                        |
| Límite de solicitudes: 3 por correo cada 10 min y 10 por IP por hora        | limiter `otp-solicitar`                               |
| Límite de verificaciones: 10 por correo cada 15 min y 30 por IP por hora    | limiter `otp-verificar`                               |
| La caché de límites usa el hash del correo, no la dirección                 | `AppServiceProvider::huellaDeCorreo`                  |
| El identificador del dispositivo se guarda hasheado                         | `dispositivos.identificador_hash`                     |

## Configuración

- `OTP_PEPPER`: clave secreta distinta por entorno. Si se cambia, los hashes guardados dejan de coincidir.
- Correo real (`MAIL_*`) y un worker de colas en ejecución: sin worker los códigos no salen (ver `docs/despliegue.md`).
- Límites y vigencia: `config/otp.php`.

## En desarrollo

Con `MAIL_MAILER=log` el correo se escribe en `storage/logs/laravel.log` al procesar la cola
(`php artisan queue:work`). Con `QUEUE_CONNECTION=sync` se escribe al instante. El seeder `UsuarioMovilSeeder`
crea a `usuario1@ejemplo.test`.

## Limpieza

`php artisan otp:limpiar` (programado a las 03:00) borra los códigos vencidos o consumidos hace más de un día.

## Pendiente

- Token corto + refresh token (hoy un único token de 90 días).
- Alerta al detectar un dispositivo nuevo (la API ya informa `dispositivo_nuevo`).
- La app móvil ya ingresa y se registra con el correo y el código (repositorio `bienestapp-movil`). Falta probar el flujo completo contra un SMTP real y el worker de colas.
