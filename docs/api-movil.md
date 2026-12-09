# API de la app móvil

Todas las rutas viven bajo `/api/v1`. Las privadas exigen `Authorization: Bearer <token>`
(token Sanctum del guard `app`, ver `docs/otp-autenticacion.md`). Las respuestas con recursos
vienen envueltas en `data`. Nunca se devuelven `id` ni `codigo_interno` del usuario.

## Públicas

| Método y ruta                                | Qué hace                                                                                                           |
| -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| `GET /catalogos`                             | Comunas, rubros, cargos (por tipo de organización), rangos de edad, tipos de consentimiento y estados de check-in. |
| `POST /registro/solicitar`                   | `{ correo }`. Envía un código por correo solo si no está registrado; responde siempre 202.                         |
| `POST /registro`                             | Crea la cuenta (ver abajo). 201 con `{ token, tipo, dispositivo_nuevo }`.                                          |
| `POST /otp/solicitar`, `POST /otp/verificar` | Acceso con código por correo (ver `docs/otp-autenticacion.md`).                                                    |

Registro: `{ correo, telefono, codigo, alias, comuna_id, rango_edad, rubro_id?, codigo_organizacion?, cargo_id?, hora_checkin?, jornada_dias?, jornada_inicio?, jornada_fin?, nombre_completo, rut, consentimientos?: string[], dispositivo_id, dispositivo_nombre }`.

**Organización y cargo.** Cada empresa o escuela tiene un código de invitación (se crea con `php artisan organizacion:crear "Nombre" empresa|escuela`). La persona lo ingresa al registrarse (`POST /organizaciones/verificar` devuelve el nombre y el tipo, con límite de 10 intentos por minuto) y elige su cargo de la lista de ese tipo (`cargos` en `GET /catalogos`). Ambos son opcionales; un código inexistente o un cargo de otro tipo se rechaza con 422. Se guardan en `app_users` y se muestran en el perfil y en el detalle del caso del panel.
Un correo ya registrado y un código incorrecto dan **el mismo 422**, para no revelar quién tiene cuenta.
`nombre_completo`, `rut` (con dígito verificador válido, módulo 11) y `telefono` son **obligatorios**: evitan fichas vacías y permiten el protocolo de emergencia. El RUT se guarda normalizado (`12345678-5`) y cifrado.

## Privadas

| Método y ruta                      | Qué hace                                                                                                                                                                                                                                                                                                                                                                                                                          |
| ---------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `GET /perfil`, `PATCH /perfil`     | Ver y editar alias, comuna, rubro, rango de edad, `hora_checkin` ("HH:MM"), la jornada laboral (`jornada_dias`, `jornada_inicio`, `jornada_fin`) y `pausado_hasta` (fecha futura o `null`). La respuesta incluye `ayuda_disponible` (dentro de la jornada, con un caso abierto o con la ayuda habilitada por el profesional).                                                                                                     |
| `POST /check-ins`                  | `{ estado, motivo?, submotivo?, nota? }`. `submotivo` es opcional y debe ser una de las subopciones del motivo elegido (`GET /catalogos` las entrega dentro de `motivos_checkin`). `estado` es `bien` o `mal`. `motivo` es obligatorio con `mal` y no se acepta con `bien`. Uno por día; si ya respondió, 422. No devuelve nada del triaje.                                                                                       |
| `GET /check-ins/hoy`               | `data` con el check-in de hoy o `null` (un "omitido" del sistema cuenta como no respondido) y `reconocimiento` (`{ dias, mensaje }` si hoy se cumple una racha de días seguidos «bien»; si no, `null`).                                                                                                                                                                                                                           |
| `GET /check-ins`                   | Últimos 30 días, del más reciente al más antiguo.                                                                                                                                                                                                                                                                                                                                                                                 |
| `GET /consentimientos`             | Todos los tipos con `otorgado`.                                                                                                                                                                                                                                                                                                                                                                                                   |
| `PUT /consentimientos/{codigo}`    | Otorga (idempotente). Código inexistente: 404.                                                                                                                                                                                                                                                                                                                                                                                    |
| `DELETE /consentimientos/{codigo}` | Revoca; el historial se conserva.                                                                                                                                                                                                                                                                                                                                                                                                 |
| `POST /ayuda`                      | Botón de ayuda inmediata (solo dentro de la jornada laboral; fuera de ella responde 403 con `disponible: false` y no abre ningún caso): abre un caso rojo (o escala el abierto) y devuelve `{ registrada, mensaje, recursos[] }` con la Mutual, las líneas de ayuda y los destinos de su comuna. Pulsarlo varias veces no duplica el caso. Si el caso no se puede registrar, igual entrega los teléfonos con `registrada: false`. |
| `POST /cuenta/eliminacion/codigo`  | Envía un código por correo para confirmar que quiere eliminar su cuenta (3 cada 10 min).                                                                                                                                                                                                                                                                                                                                          |
| `DELETE /cuenta`                   | `{ codigo }`. Elimina (oculta) la cuenta; código inválido: 422 sin cambios (5 cada 10 min).                                                                                                                                                                                                                                                                                                                                       |
| `POST /salir`                      | Revoca el token usado.                                                                                                                                                                                                                                                                                                                                                                                                            |
| `GET /yo`                          | Alias y rango de edad (verificación de sesión).                                                                                                                                                                                                                                                                                                                                                                                   |

## Pendiente

- Exportación de datos de la persona (derecho de portabilidad, Ley 21.719).
- Token corto con refresh token, notificaciones push desde el servidor y publicación en tiendas.

## Eliminación de cuenta (borrado lógico)

Eliminar la cuenta **oculta** los datos en vez de borrarlos (`eliminado_at` en `app_users` e `identidades`):

- Se revocan los tokens y los consentimientos vigentes (el historial de consentimientos se conserva).
- La identidad pierde su `correo_hash` (no se encuentra por correo y el correo puede registrarse de nuevo) y queda oculta. Su contenido sigue cifrado en la base.
- Se conservan, ligados al perfil oculto: casos, notas clínicas, check-ins y consentimientos. Los casos siguen visibles para el equipo con la marca "Cuenta eliminada".
- Se confirma con un código por correo, porque la app no puede deshacerlo.

### Purga definitiva (acción de administrador)

El borrado lógico conserva los datos personales cifrados. Borrarlos de verdad es una **acción deliberada**: no hay plazo en el código ni corre sola; lo ordena un administrador cuando lo dicte la política de conservación.

```bash
php artisan cuentas:purgar                      # simulación: cuenta qué se borraría
php artisan cuentas:purgar --antes-de=2026-01-01 --ejecutar --operador="Nombre o cargo"
php artisan cuentas:purgar --cuenta=<codigo_interno> --ejecutar --operador="..."   # una solicitud puntual
```

- Borra identidad (correo, nombre, RUT, teléfono) y dispositivos de cuentas **ya eliminadas**. Nunca toca cuentas activas.
- Conserva el perfil seudónimo oculto, casos, notas, check-ins y consentimientos, que quedan sin ningún dato identificable.
- Sin `--ejecutar` solo simula. Con `--ejecutar` exige `--operador` y pide confirmación (salvo `--force`).
- Cada purga queda en `purgas_cuentas` (operador, criterio, cuántas cuentas), sin datos de personas.
- La purga del registro clínico (casos, notas) no existe: depende de lo que defina la política y la normativa de fichas clínicas.

## Jornada laboral (alcance del seguimiento)

El seguimiento solo cubre lo laboral: lo que ocurre fuera de la jornada de cada persona queda fuera (es ajeno) y no se mide ni se alerta.

- Cada persona tiene su propia jornada: días de la semana (`jornada_dias`, ISO: 1 = lunes ... 7 = domingo), `jornada_inicio` y `jornada_fin`. Por defecto, lunes a viernes de 08:00 a 18:00 (zona `APP_TIMEZONE`). Debe durar al menos una hora.
- **Check-ins omitidos:** el comando de las 23:55 solo marca omitido en días laborales de esa persona; fines de semana y días libres no cuentan ni abren casos.
- **Hora del check-in:** debe caer dentro de la jornada (por defecto, 17:00; si no se elige, una hora antes de que termine la jornada).
- **Dashboard:** la espera de un caso sin asignar cuenta solo minutos de jornada de la persona, y los casos que "piden atención" se miden en jornadas laborales sin actividad (no en días de calendario).
- **Botón de ayuda:** en esta etapa, fuera de la jornada no está disponible, salvo que la persona tenga un caso abierto o que su profesional asignado lo habilite por unas horas (`AYUDA_HORAS_HABILITACION`; queda en la línea de tiempo del caso). Se puede habilitar a toda hora con `AYUDA_SOLO_EN_JORNADA=false` en el `.env`, sin tocar código). El mensaje de rechazo incluye 131, 133 y *4141 como referencia, sin abrir caso.
- No se limitó, por no haberse pedido: responder un check-in fuera de horario.

## Acceso de demostración (solo desarrollo)

`POST /api/v1/demo/login` `{ usuario, password, dispositivo_id, dispositivo_nombre }` entra con usuario y contraseña, sin código por correo, para probar la app móvil. Solo funciona con `ACCESO_DEMO=true` **y** en los entornos `local` o `testing`: en producción responde 404 aunque esté activado. Solo admite los usuarios de `config/seguimiento.php` (hoy `usuario1`, contraseña `password`, de la organización "Colegio"; se crea con `UsuarioMovilSeeder`).

## Consentimiento del asistente de IA

> **IA apagada en el piloto:** el permiso `usar_asistente_ia` no aparece en `/catalogos` ni `/consentimientos`, otorgarlo da 404 y en el registro se ignora. Ver `ia-modulo-futuro.md`.

El consentimiento `usar_asistente_ia` aparece en `GET /api/v1/consentimientos` y en los catálogos como los demás.
Sin él, los check-ins no se envían a la IA. Con él, el texto del check-in (sin RUT, teléfonos ni correos) se procesa
en Amazon Bedrock para orientar al profesional; la persona no recibe nada de la IA en esta fase.

## Política de privacidad

`POST /api/v1/registro` exige `politica_version` con la versión vigente (`config('privacidad.version')`, hoy `1.3`).
Si falta o es otra, responde 422 y no crea la cuenta. Se guarda en `app_users.politica_version` y
`politica_aceptada_at`. El texto vive en la app (`bienestapp-movil/src/constants/politica-privacidad.ts`); al cambiarlo
hay que subir la versión en los dos lados.

## Chat de apoyo con IA (`/api/v1/asistente`)

> **IA apagada en el piloto:** `GET /asistente` responde `disponible: false` con `motivo: "apagado"`; la app debe ocultar la opción. Ver `ia-modulo-futuro.md`.

Requiere sesión. Solo funciona con `ASISTENTE_IA_HABILITADO=true`, con el consentimiento `usar_asistente_ia`, dentro de la
jornada laboral y sin un caso rojo abierto. La conversación es de la persona: el equipo profesional no la ve.

- `GET /asistente`: `data` trae `disponible`, `motivo` (`apagado`, `sin_permiso`, `fuera_de_jornada`, `caso_rojo`, `limite`),
  `mensaje` (texto para mostrar), `puede_iniciar` (hay check-in de hoy y la conversación no empieza), `ofrecer_profesional` (solo si la IA lo sugirió en su último mensaje), `maximo_caracteres` y los `mensajes` de hoy.
- `POST /asistente/iniciar`: la IA abre la conversación con un saludo según el check-in de hoy (una sola vez; si la IA falla no guarda nada). Devuelve lo mismo que `GET /asistente`. La app lo llama sola tras el check-in.
- `POST /asistente/mensajes` `{mensaje}`: 201 con `usuario`, `asistente`, `ofrecer_profesional`, `riesgo` y `recursos`.
  403 si no está disponible (con `motivo`); 503 si la IA falla (no se guarda nada). Límite de 20 por minuto y 30 mensajes por día.
  Si el texto contiene una señal de riesgo (reglas fijas, sin IA), se abre o escala un caso rojo con el motivo
  «Señal de riesgo en el chat de apoyo», la respuesta es un texto fijo y `recursos` trae los números de ayuda.
- `POST /asistente/profesional` `{modalidad: en_linea|presencial}`: 201. Abre un caso amarillo (o suma el motivo al caso abierto)
  con el motivo «Pide hablar con un profesional (en línea)» o «Pide atención presencial en el lugar de trabajo». No requiere el
  consentimiento de IA, pero sí estar dentro de la jornada (403 si no).

Los mensajes (`mensajes_ia`) van cifrados y se borran al purgar la cuenta. El prompt está en `resources/prompts/asistente-v1.md`.

## Estado de la app móvil durante el piloto

- **Chat de apoyo (IA):** la pestaña está oculta en la app. Las rutas `/asistente` siguen existiendo, pero con la IA apagada responden `disponible: false`.
- **Contactos de confianza:** retirados. No hay pantalla, ruta ni envío de SMS.
- **Pantalla «Hoy»:** el protagonista es elegir el estado de ánimo; la nota es opcional y queda detrás de «Agregar una nota».
- **Sin conexión:** si la app no puede hablar con el servidor, ofrece «Reintentar conexión» y «Cerrar sesión».
- **Registro:** se hace en dos pasos (correo y código; luego datos personales, perfil, jornada y política). El botón queda desactivado hasta completar los datos obligatorios.

## Motivo del estado

Cuando la persona envía un estado que no es «bien», la app le pide elegir **por qué**. El valor viaja en `motivo` y el servidor lo guarda en `check_ins.motivo`. Las respuestas de `/check-ins` incluyen `motivo` y `motivo_etiqueta`, y `GET /catalogos` publica la lista en `motivos_checkin`.

| Valor                 | Texto                         | Descripción (`nota`)     |
| --------------------- | ----------------------------- | ------------------------ |
| `sobrecarga_laboral`  | Sobrecarga laboral            | Opcional                 |
| `convivencia_laboral` | Convivencia laboral           | Opcional                 |
| `personal_en_hogar`   | Problema personal en el hogar | Opcional                 |
| `otro`                | Otro                          | **Obligatoria** (mín. 3) |

La descripción viaja en `nota` (máx. 500). Con cualquier motivo se puede dejar; con `otro` es obligatoria y, si falta, la API responde 422 con «Cuéntanos cuál es el motivo». Los motivos anteriores «estrés laboral» y «problema personal que afecta lo laboral» se convirtieron a `sobrecarga_laboral` y `otro`.

Los valores válidos son los del enum `App\Enums\MotivoCheckIn`; la app los tiene copiados en `src/constants/motivos.ts`, así que al cambiar uno hay que cambiar los dos lados. El motivo no entra en el triaje: solo se registra y se muestra al equipo.

**Estados que ofrece la app:** solo `bien` y `mal`; el detalle de lo que pasa va en el motivo. Los estados `cansado`, `mal_emocional` y `mal_fisico` se retiraron: la API los rechaza con 422 y no aparecen en `/catalogos`. Siguen existiendo en el enum solo por los registros anteriores y para el triaje, que los cuenta como negativos.
