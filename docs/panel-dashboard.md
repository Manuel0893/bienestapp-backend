# Dashboard de monitoreo (panel de psicólogos)

Panel web para profesionales de salud mental. Recibe los casos amarillos y rojos que genera el triaje a partir de los check-ins de la app móvil, y permite gestionarlos hasta su cierre o derivación. Está hecho con Inertia y React; la lógica vive en `app/Services` y los controladores (`app/Http/Controllers/Panel`) son delgados.

## Quién puede entrar

- Solo usuarios autenticados y verificados que tengan una **ficha en `profesionales`**. Sin ficha no se ve ningún caso.
- **Supervisor** (`profesionales.es_supervisor`): además ve todos los casos, la carga del equipo y las estadísticas, gestiona los turnos y puede reabrir y reasignar casos. No ve las notas clínicas de otros profesionales. Hoy ese indicador se cambia directamente en la base de datos.
- El panel y la app móvil usan guards distintos: el panel usa sesión web (Fortify) y la app usa Sanctum con el guard `app`.

## Rutas (`/panel`)

| Método y ruta                                      | Qué hace                                                                      |
| -------------------------------------------------- | ----------------------------------------------------------------------------- |
| `GET /dashboard`                                   | Resumen del profesional (ver más abajo).                                      |
| `GET /panel/metricas`                              | Métricas del piloto con gráficos e informe imprimible (solo supervisores).    |
| `GET /panel/metricas/datos`                        | Informe de datos en tablas, con numerador y denominador (solo supervisores).  |
| `GET /panel/metricas/datos.csv`                    | Mismo informe de datos en CSV para Excel (solo supervisores).                 |
| `GET /panel/registro`                              | Registro diario de las personas y su semana, con color de seguimiento.        |
| `GET /panel/casos`                                 | Bandeja de casos con filtros.                                                 |
| `GET /panel/casos/{caso}`                          | Detalle del caso con línea de tiempo, notas, llamadas y orientación de la IA. |
| `POST /panel/casos/{caso}/tomar`                   | Toma un caso nuevo y sin asignar (valida el cupo).                            |
| `POST /panel/casos/{caso}/devolver`                | Devuelve el caso a la bandeja.                                                |
| `POST /panel/casos/{caso}/reclasificar`            | Cambia el nivel (amarillo o rojo).                                            |
| `POST /panel/casos/{caso}/derivar`                 | Deriva a la Mutual, red pública o línea de ayuda.                             |
| `POST /panel/casos/{caso}/seguimiento`             | Inicia el seguimiento (caso en contacto o derivado).                          |
| `POST /panel/casos/{caso}/cerrar`                  | Cierra el caso.                                                               |
| `POST /panel/casos/{caso}/reabrir`                 | Reabre un caso cerrado (solo supervisor).                                     |
| `POST /panel/casos/{caso}/reasignar`               | Pasa un caso abierto a otro profesional (solo supervisor).                    |
| `POST /panel/casos/{caso}/notas`                   | Agrega una nota clínica.                                                      |
| `POST /panel/casos/{caso}/identidad`               | Protocolo de emergencia: consulta la identidad real.                          |
| `POST /panel/casos/{caso}/habilitar-ayuda`         | Habilita el botón de ayuda de la persona por unas horas (`horas`).            |
| `POST /panel/casos/{caso}/llamadas`                | Registra una llamada en un caso rojo.                                         |
| `POST /panel/orientaciones/{orientacion}/revision` | Confirma o descarta una orientación de la IA.                                 |
| `GET/POST/PUT/DELETE /panel/turnos`                | Guardia y turnos (escritura solo supervisores).                               |

## Cómo nace un caso (triaje)

`TriajeService` evalúa los check-ins posteriores al último caso cerrado. Los umbrales son **provisionales** y deben definirse con el equipo psicológico antes del piloto.

| Señal                                                                                                                                           | Nivel                | Motivo                              |
| ----------------------------------------------------------------------------------------------------------------------------------------------- | -------------------- | ----------------------------------- |
| 5 check-ins seguidos "mal" (o "mal emocional" de registros anteriores)                                                                          | Rojo                 | Tendencia de ánimo                  |
| 3 días «mal» en los últimos 7, aunque no sean seguidos (también cuentan los anteriores «cansado», «mal emocional» y «mal físico»; configurable) | Amarillo             | Tendencia de ánimo                  |
| 3 omitidos seguidos                                                                                                                             | Amarillo             | Check-ins omitidos                  |
| Botón de ayuda de la app                                                                                                                        | Rojo                 | Solicitud directa del usuario       |
| Señal de riesgo en el chat de apoyo                                                                                                             | Rojo                 | Señal de riesgo en el chat de apoyo |
| «Pedir un profesional» en el chat                                                                                                               | Amarillo             | Pide hablar con un profesional      |
| Orientación de la IA                                                                                                                            | Amarillo (nunca más) | Señal de la IA                      |

También se puede definir, en `.env`, un número de días «mal» **seguidos** que abren el amarillo (`TRIAJE_AMARILLO_DIAS_SEGUIDOS`, 0 = desactivado), además de la regla de días dentro de la ventana (`TRIAJE_AMARILLO_DIAS_MAL` en `TRIAJE_AMARILLO_VENTANA_DIAS` días).

Si la persona ya tiene un caso abierto no se duplica: se suma el motivo y, si la señal es roja y el caso era amarillo, se escala.

## Ciclo de vida de un caso

Estados (`EstadoCaso`): `nuevo`, `en_contacto`, `en_seguimiento`, `derivado`, `cerrado`. Niveles (`NivelCaso`): `amarillo` y `rojo`.

Regla de integridad: `casos.estado` y `casos.asignado_a` solo cambian dentro de la **misma transacción** que crea su registro en `caso_eventos`. La línea de tiempo es por tanto un historial completo y confiable. Los tipos de evento son: creado, tomado, devuelto, reclasificado, derivado, seguimiento iniciado, identidad consultada, contactos alertados, reabierto, reasignado, llamada registrada, tema del chat, ayuda habilitada y cerrado.

Los casos nunca se eliminan (`CasoPolicy::delete` devuelve falso).

## Permisos por acción (`CasoPolicy`)

| Acción                                         | Quién puede                                                                      |
| ---------------------------------------------- | -------------------------------------------------------------------------------- |
| Ver la bandeja                                 | Cualquier profesional                                                            |
| Ver un caso                                    | Cualquier profesional si está sin asignar; si no, el asignado y los supervisores |
| Tomar                                          | Profesional, caso nuevo y sin asignar, con cupo disponible                       |
| Devolver, reclasificar, derivar, cerrar, notas | Solo el asignado, con el caso abierto                                            |
| Iniciar seguimiento                            | El asignado, con el caso en contacto o derivado                                  |
| Ver identidad real                             | El asignado, en un caso rojo o amarillo abierto (`PANEL_IDENTIDAD_EN_AMARILLO`)  |
| Registrar llamada                              | El asignado, en un caso rojo abierto                                             |
| Habilitar el botón de ayuda de la persona      | El asignado, con el caso abierto (4, 24 o 72 horas)                              |
| Reabrir                                        | Supervisor, caso cerrado                                                         |
| Reasignar                                      | Supervisor, caso abierto                                                         |
| Ver equipo y estadísticas                      | Supervisor                                                                       |

Los turnos se rigen por `TurnoPolicy`: lectura para todos los profesionales; crear, editar y borrar solo para supervisores y solo turnos que no han terminado.

## Pantallas

### Dashboard

Servido por `ResumenPanelService` y `EstadisticasPanelService`. Se actualiza solo cada 30 segundos.

- **Sin asignar**, con el tiempo de espera. La espera cuenta solo minutos de la jornada laboral de la persona.
- **Mis casos** y el cupo disponible del profesional.
- **Casos que piden atención**: sin actividad medida en jornadas laborales, no en días de calendario.
- **Guardia vigente** (turnos titular y respaldo).
- **Vista de supervisor** con la carga del equipo y estadísticas (carga diferida, con esqueleto de carga).
- Los casos rojos destacan con un aviso emergente prioritario.

### Registro

Módulo para seguir lo que las personas marcan a diario en la app (`RegistroPanelService`, `RegistroController`, página `panel/registro/index`). Lo ve cualquier profesional con ficha validada.

- **Resumen** por color (rojo, amarillo, verde), con total y cuántas personas no respondieron hoy; cada tarjeta filtra la lista.
- **Motivos de la semana:** cuatro contadores (sobrecarga laboral, convivencia laboral, problema personal en el hogar y otro) con los registros de los últimos siete días. Cada persona y día cuenta una vez.
- **Lista por persona** (solo alias y comuna) con una fila de siete puntos de colores, uno por día de la semana, y el último estado marcado con su motivo. Se puede ordenar por nivel, por último registro o por alias.
- **Color de seguimiento:** el del caso abierto manda (rojo sobre amarillo); sin caso, tres o más respuestas negativas en la semana dan amarillo; el resto es verde.
- **Actividad reciente:** los últimos registros respondidos, del más nuevo al más antiguo, con una actualización automática cada 30 segundos.
- **Animaciones** con anime.js: al cambiar el orden o el color las filas se reacomodan con transición. Se respeta la preferencia «menos movimiento».
- **Privacidad:** solo aparecen las personas con el permiso «compartir con el profesional» vigente (`PANEL_REGISTRO_REQUIERE_CONSENTIMIENTO`, por defecto activo). No se muestran nombre, RUT, teléfono ni el texto de las notas.
- **Colores:** verde «bien», amarillo «mal» (también los estados anteriores) y rojo para la emergencia: el día en que la persona activó el botón de ayuda se marca en rojo con la etiqueta «Emergencia», y su fila se destaca mientras el caso rojo siga abierto.
- **Texto escrito:** el detalle por día incluye la nota que escribió la persona solo para el profesional asignado a su caso abierto; el resto del equipo ve el resto del detalle sin el texto.
- **Detalle por día:** cada persona tiene el botón «Ver detalle por día», que despliega los 7 días con estado, motivo, submotivo y hora (sin notas). En el caso, «Registro de la semana» trae el mismo detalle en tarjetas, con la nota solo para el profesional asignado.
- **Estado y motivo específico:** cada registro muestra el estado con su color (verde «bien», rojo «mal», gris sin respuesta) y, si la persona lo indicó, el motivo y el submotivo elegidos en la app (p. ej. «Convivencia laboral · Hostigamiento»), tanto en la lista de personas como en «Registros recientes».
- **Registro semanal en el caso:** el detalle de un caso incluye la semana día por día, el conteo por estado y un recuadro con el último motivo indicado por la persona. La nota de cada día solo la ve el profesional asignado.

### Bandeja y detalle del caso

La bandeja filtra por nivel, estado y asignación. El detalle muestra la línea de tiempo, los motivos detectados, las notas clínicas (solo las ve el asignado), las llamadas registradas, los destinos sugeridos según la comuna de la persona y la tarjeta **Orientación de apoyo (IA)**.

### Protocolo de emergencia

En un caso rojo abierto (o amarillo, mientras `PANEL_IDENTIDAD_EN_AMARILLO` esté activo, que es lo habitual), el profesional asignado puede ver el nombre, RUT y teléfono reales de la persona. Requisitos: que la persona haya dado su consentimiento, un **motivo obligatorio** y el registro automático del evento `identidad_consultada` en la línea de tiempo (con el nombre del profesional).

### Registrar llamada

En casos rojos aparece el botón "Registrar llamada" con la constancia de a quién se llamó (Carabineros 133, SAMU 131, Bomberos 132, *4141, la persona, etc.), qué profesional lo hizo y qué se acordó. El texto va cifrado y solo lo ve el asignado. **El panel no enlaza para marcar**: la llamada la hace el profesional.

### Guardia y turnos

Lectura para todos. Los supervisores crean, editan y borran turnos que no han terminado. Los turnos definen quién está en guardia (titular o respaldo).

### Métricas del piloto (solo supervisores)

Servida por `MetricasPilotoService`; se abre desde «Métricas del piloto» en el menú. Se elige el período (`desde` es la semana 1) y, si se conoce, cuántos funcionarios fueron invitados (para U3).

- **Tarjetas** con U1, U2, U3, R1, R2, R3, E1 a E4 y la coincidencia IA–profesional: valor, meta, estado (En meta, Bajo meta, Sin meta, Pendiente u Oculta) y una nota que explica el cálculo. E1, E3 y E4 salen «Pendiente» hasta construir C1, C4 y C2.
- **Gráficos** (SVG, sin librerías externas): adherencia semanal contra la meta de 60 %, carga del equipo contra el límite de 80 %, casos nuevos por nivel y resueltos en verde por semana, check-ins por estado y derivaciones por destino.
- **Imprimir informe:** el botón usa la impresión del navegador (también sirve «Guardar como PDF»). Al imprimir se ocultan el menú y los filtros, y aparece un encabezado con el período y la fecha de generación.
- **Informe de datos** (botón «Informe de datos», `/panel/metricas/datos`): las mismas cifras en formato sobrio, solo tablas. Trae 1) indicadores con fórmula, numerador, denominador, valor, meta, estado y nota; 2) una fila por semana (adherencia, casos nuevos amarillos y rojos, resueltos, carga); 3) check-ins por estado; 4) derivaciones por destino. Se puede imprimir o descargar en CSV (separador `;`, abre bien en Excel en español). Se generan con el mismo período y las mismas reglas de supresión.
- **Ayuda sobre las métricas:** el significado de las letras (U = Uso, R = Respuesta, E = Efecto o señales) y de cada indicador (qué mide, para qué sirve, a qué pregunta del plan responde) está en `resources/js/lib/glosario-metricas.ts`. En los gráficos aparece como desplegable «¿Qué significan U, R y E?» y «¿Qué significa?» en cada tarjeta; el informe de datos incluye la guía y un glosario impreso al final.
- **Privacidad:** solo totales y proporciones; nunca ids, alias ni `codigo_interno`. Un resultado basado en menos de 5 personas se muestra «< 5» y su nota no revela cifras. Los destinos con menos de 5 derivaciones también se ocultan.
- **Límites conocidos:** R3 se reconstruye con el profesional asignado hoy y el cupo actual; E2 se ancla en la apertura del caso (decisión pendiente: apertura o cierre); el cálculo de la jornada usa la jornada actual de cada persona.

## Orientación de apoyo con IA

> **Apagada en el piloto** (sin presupuesto para un proveedor). Esta sección describe el módulo para cuando se active; ver `docs/ia-modulo-futuro.md`.

Tras un check-in, una IA (Amazon Bedrock; simulada en desarrollo) entrega al profesional un resumen, señales y un nivel sugerido. **No diagnostica.**

- El triaje por reglas es el piso: la IA solo puede subir hasta amarillo; nunca baja ni cierra un caso.
- Todo queda pendiente hasta que el profesional asignado lo **confirma o descarta**.
- No se hace nada sin el consentimiento `usar_asistente_ia`, en casos rojos o si la IA falla; el check-in sigue igual.
- Al modelo solo van el estado, la nota (sin RUT, teléfonos ni correos) y los estados previos; nunca nombre, alias ni teléfono.
- Resumen y señales van cifrados y solo los ve el profesional asignado.
- Configuración en `config/asistente.php` y `.env`. Está apagada por defecto. El prompt versionado está en `resources/prompts/orientacion-v1.md`.

## Jornada laboral

El seguimiento solo cubre lo laboral. La jornada de cada persona (días, inicio y fin) define cuándo cuentan los omitidos, las esperas del dashboard y el botón de ayuda. Lo que ocurre fuera queda como ajeno.

## Animaciones

Se usa anime.js. Los casos rojos destacan (borde que late, aviso prioritario); los amarillos y el monitoreo son sobrios (números que cuentan, barras que crecen). Se respeta la preferencia "menos movimiento".

## Pendiente del panel

- Escalamiento de casos rojos sin atender: a quién y tras cuánto tiempo.
- Decidir si los casos derivados siguen siendo gestionables y si las notas clínicas se pueden editar.
- Gestión de supervisores y profesionales desde el panel (hoy se cambia en la base).
- Mensajería real con el profesional (hoy solo se registra la solicitud).
- Medir la coincidencia de los profesionales con la IA (confirmadas vs. descartadas).
- Confirmación de borrado propia en vez de `window.confirm`.
- Definir umbrales del triaje con el equipo psicológico.
