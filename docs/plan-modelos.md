# Plan de trabajo de Bienestapp

Actualizado el 2026-11-17. Los modelos, el panel de psicólogos, el login por OTP y la API móvil
están hechos; lo pendiente está al final. Detalle de cada parte en `docs/otp-autenticacion.md`
y `docs/api-movil.md`.

## Hecho

### Modelos, enums y datos

- [x] Enums en `app/Enums`: `EstadoCheckIn`, `RangoEdad`, `NivelCaso`, `EstadoCaso`, `TipoEventoCaso`
      (incluye `seguimiento_iniciado` e `identidad_consultada`), `RolTurno`, `TipoDestino`.
- [x] Los 19 modelos con `protected $table`, `casts()` y relaciones. `Identidad` no se relaciona con `AppUser`:
      se unen solo por `codigo_interno`. Campos sensibles cifrados y en `$hidden`.
- [x] Factories de todos los modelos principales y seeders (`CatalogosSeeder`, `UserSeeder`, `DemoSeeder`),
      con datos ficticios.
- [x] Migraciones sobre tablas existentes (excepciones a la regla "no crear migraciones nuevas", documentadas):
      `telefono_hash` en `identidades`, `otp_codigos`, `dispositivos`, `personal_access_tokens`,
      cinco ampliaciones del enum `caso_eventos.tipo` (la última, `llamada_registrada`), la tabla `llamadas_caso`, `es_supervisor` en
      `profesionales`, `eliminado_at` (borrado lógico) en `app_users`, `identidades` y `contactos`, la jornada laboral (`jornada_*`) en `app_users`, y la tabla `purgas_cuentas` y la invitación (`token_hash`, `invitacion_expira_at`) en `app_user_contacto`.

### Servicios (`app/Services`)

- [x] `TriajeService`, `CasoService` (cada cambio de estado, asignación o nivel va en la misma transacción
      que su `caso_eventos`), `CheckInService`, `ConsentimientoService`, `DerivacionService`,
      `ProfesionalService`, `RegistroUsuarioService` (incluye la consulta de identidad en emergencia y el registro
      desde la app), `OtpService`, `ResumenPanelService`, `EstadisticasPanelService`.

### Panel de psicólogos (Inertia + React)

- [x] Bandeja de casos con filtros y detalle con línea de tiempo.
- [x] Acciones: tomar, devolver, reclasificar, derivar, iniciar seguimiento, cerrar y notas clínicas.
- [x] Protocolo de emergencia: ver la identidad real en un caso rojo, con motivo obligatorio y registro en la línea de tiempo.
- [x] Dashboard: sin asignar con tiempo de espera, mis casos y cupo, casos que piden atención, guardia vigente
      y actualización cada 30 s. Vista de supervisor con la carga del equipo y estadísticas (carga diferida).
- [x] Guardia y turnos: lectura para todos los profesionales; crear, editar y borrar solo para supervisores
      y solo turnos que no terminaron.
- [x] Jornada laboral por persona (días y horario): el seguimiento, los omitidos, las esperas del dashboard y el botón de ayuda
      solo cubren lo que ocurre dentro de ella; lo demás queda ajeno.
- [x] Reabrir casos cerrados y reasignar casos abiertos (solo supervisores, que ven todos los casos pero no las notas ajenas).
- [x] Casos rojos: botón rojo "Registrar llamada" con constancia de a quién se llamó (Carabineros 133, SAMU 131, Bomberos 132,
      *4141, la persona, etc.), qué profesional lo hizo y qué se acordó; el texto va cifrado y solo lo ve el asignado.
      El panel no enlaza para marcar: la llamada la hace el profesional.
- [x] Animaciones con anime.js: los casos rojos destacan (borde que late, aviso emergente prioritario en el dashboard);
      los amarillos y el monitoreo son sobrios (números que cuentan, barras que crecen). Respeta "menos movimiento".
- [x] `CasoPolicy` y `TurnoPolicy`.

### Orientación de apoyo con IA (fase 1)

- [x] Tras un check-in, una IA (Amazon Bedrock; simulada en desarrollo) entrega al profesional información clave:
      resumen, señales y nivel sugerido. **No diagnostica.** Reglas: el triaje por reglas es el piso (la IA solo puede
      subir hasta amarillo, abriendo un caso con el motivo "Señal de la IA"; nunca baja ni cierra); todo queda pendiente
      hasta que el profesional asignado lo **confirma o descarta** en la tarjeta "Orientación de apoyo (IA)" del caso;
      sin consentimiento (`usar_asistente_ia`), en casos rojos o si la IA falla, no se hace nada y el check-in sigue igual.
- [x] Privacidad: al modelo solo van el estado, la nota (sin RUT, teléfonos ni correos) y los estados previos; nunca
      nombre, alias ni teléfono. Resumen y señales van cifrados y solo los ve el profesional asignado.
- [x] Configuración en `config/asistente.php` y `.env` (`ASISTENTE_IA_HABILITADO`, `ASISTENTE_IA_DRIVER`,
      `BEDROCK_MODEL_ID`, `AWS_BEARER_TOKEN_BEDROCK`, `AWS_BEDROCK_REGION`). Apagada por defecto. El prompt versionado
      está en `resources/prompts/orientacion-v1.md`. Excepción a "sin migraciones nuevas": tabla `orientaciones_ia`.

### Chat de apoyo con IA (fase 2)

- [x] Pestaña «Apoyo» en la app: conversación diaria con la IA (Bedrock; simulada en desarrollo) que escucha, sugiere pausas y rutinas
      de desconexión y ofrece hablar con un profesional (en línea o presencial). Conversación privada y cifrada (`conversaciones_ia`,
      `mensajes_ia`); el equipo no la ve. Misma puerta que la fase 1: consentimiento, jornada, sin caso rojo, límite diario.
- [x] Al registrar el check-in, la app abre el chat y la IA saluda según el estado de hoy; la opción de hablar con un profesional
      aparece cuando la IA la sugiere o si la persona la pide («Prefiero hablar con una persona»).
- [x] Temas por palabras clave (`TemaChat`: sueño, carga laboral, conflicto, familia, ánimo, ansiedad, dolor, economía, aislamiento): si la persona tiene un caso abierto, la línea de tiempo recibe un evento «Temas mencionados en el chat de apoyo» con solo las etiquetas, sin repetir, sin el texto. Lista inicial por revisar con un psicólogo; hoy no abre casos nuevos (política v1.2).
- [x] Señales de riesgo por reglas fijas (no por el modelo): abren o escalan un caso rojo y responden con texto fijo y los números de ayuda.
- [x] «Pedir un profesional» abre un caso amarillo (o suma el motivo al abierto). El canal de mensajes con el profesional aún no existe.

### Política de privacidad

- [x] Texto en la app (pantalla `/privacidad`, enlazada desde el registro y el Perfil), basado en las leyes 19.628, 21.719 y
      20.584 y en el RGPD e ISO/IEC 27001/27701. El registro exige aceptarla y deja constancia de versión y fecha en `app_users`.

### App móvil (`/api`)

- [x] Acceso por OTP enviado por correo con Sanctum (guard `app`), límites por correo e IP, dispositivos hasheados.
- [x] Catálogos, registro con código por correo, perfil, check-in diario, consentimientos,
      botón de ayuda inmediata y eliminación de cuenta con borrado lógico confirmada por código por correo y purga definitiva de datos personales
      por orden de un administrador (`cuentas:purgar`, sin plazo automático, auditada).

### App móvil (`bienestapp-movil`, React Native con Expo)

- [x] API versionada en `/api/v1`.
- [x] Acceso por correo, registro, check-in diario, historial, perfil con jornada laboral,
      consentimientos, botón de ayuda y eliminar cuenta. Paleta suave pensada para la comodidad (claro y oscuro), con selector de tema en el Perfil (Automático, Claro u Oscuro; se guarda en el teléfono).
- [x] Acceso de demostración `usuario1` (Colegio), solo en desarrollo.
- [x] Recordatorio diario del check-in con notificaciones locales (`expo-notifications`): se ofrece en Hoy la primera vez y se activa o apaga en el Perfil. Usa la hora y los días de la jornada, no avisa si hoy ya respondió, y permite elegir «Bien», «Cansado/a» u «Otro estado» (abre la app) desde la notificación. Si la persona no responde, se repite cada 30 min, 1 h, 2 h o 3 h a elección (por defecto 2 h, o «No repetir»), sin pasar del fin de su jornada. Sin servidor ni datos de la persona. **Falta probarlo en un teléfono real** (la web no tiene notificaciones).
- [ ] Pendiente en la app: notificaciones push desde el servidor (hoy solo locales), pausar la app, refresh token y publicación en tiendas.

### Tareas programadas (`routes/console.php`)

- [x] 23:55 `checkins:registrar-omitidos`, 03:00 `otp:limpiar`, 03:10 `sanctum:prune-expired`.
- [x] Zona horaria configurable con `APP_TIMEZONE` (`America/Santiago`).

### Pruebas

- [x] 292 tests Pest (modelos, servicios, políticas, panel, API, comandos y alertas), usando solo datos ficticios.

## Pendiente

### Necesita una decisión

- [ ] Política de privacidad: revisión por un abogado, y completar los datos entre corchetes del texto (correo de privacidad,
      domicilio, plazo de conservación del registro clínico). Pedir nueva aceptación a las cuentas existentes cuando cambie la versión.
- [ ] IA: revisión del prompt y del texto del consentimiento por un psicólogo y un abogado; modelo y región de
      Bedrock (privacidad y transferencia de datos); si la IA puede escalar a rojo por sí sola (hoy no, solo amarillo).

- [x] Se retiraron el SMS y los contactos de confianza (3 dic 2026): el acceso usa código por correo.
- [ ] Canal para avisar de un dispositivo nuevo (por correo).
- [ ] La app móvil debe cambiar el ingreso de teléfono a correo.
- [ ] Escalamiento de casos rojos sin atender: a quién y tras cuánto tiempo.
- [ ] Si los casos derivados siguen siendo gestionables (hoy sí) y si las notas clínicas se pueden editar.

### Por construir

- [ ] IA, fases siguientes: mensajería real con el profesional (hoy solo se registra la solicitud), rutinas guiadas para verde,
      retención del chat (hoy se borra al purgar la cuenta; evaluar un plazo automático) y medir cuánto coinciden los profesionales con la IA (confirmadas vs. descartadas).

- [ ] Exportación de datos de la persona (Ley 21.719).
- [ ] Política de conservación: cuándo ejecutar la purga (`cuentas:purgar`, hecha) y qué hacer con el registro clínico (casos y notas).
- [ ] Token corto con refresh token (hoy un único token de 90 días).
- [ ] Recordatorio del check-in (requiere notificaciones push).
- [ ] Gestión de supervisores y profesionales desde el panel (hoy `es_supervisor` se cambia en la base).
- [ ] Mensajes de validación en español (`lang/es`) y confirmación de borrado propia en vez de `window.confirm`.
- [ ] Producción: cron de `schedule:run`, worker de colas (`queue:work`, necesario para avisar a los contactos) y `OTP_PEPPER` propio por entorno.
