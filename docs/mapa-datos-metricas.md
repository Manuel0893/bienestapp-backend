## 1. Propósito

Este documento muestra, de forma concreta, **qué información recibe el sistema desde la app móvil**, dónde queda guardada y **qué métrica del piloto puede calcularse con ella** (`docs/plan-evaluacion-piloto.md`). Sirve para decidir qué datos comparar y detectar qué falta antes de la Puerta 1.

Está construido desde el código a 5 de diciembre de 2026: validaciones de `app/Http/Requests/Api`, esquema de la base y servicios. Los ejemplos usan **datos ficticios**.

> Principio del piloto: solo se mide lo necesario y se reportan totales. Ninguna métrica usa filas por persona, y los grupos de menos de 5 personas se ocultan.

## 2. Qué envía la app

### 2.1 Al registrarse (`POST /api/v1/registro`)

| Dato                                            | Obligatorio | Dónde se guarda                                       | Sensible | Para qué sirve en el piloto                                                                                                |
| ----------------------------------------------- | ----------- | ----------------------------------------------------- | -------- | -------------------------------------------------------------------------------------------------------------------------- |
| `correo`                                        | Sí          | `identidades.correo` (cifrado) y `correo_hash`        | Sí       | Acceso con código. No se usa en métricas                                                                                   |
| `telefono`                                      | Sí          | `identidades.telefono` (cifrado) y `telefono_hash`    | Sí       | Solo emergencia. No se usa en métricas                                                                                     |
| `codigo` (OTP)                                  | Sí          | No se guarda; se verifica                             | —        | —                                                                                                                          |
| `nombre_completo`, `rut`                        | Sí          | `identidades` (cifrado; RUT validado y normalizado)   | Sí       | Solo protocolo de emergencia. No se usa en métricas                                                                        |
| `alias`                                         | Sí          | `app_users.alias`                                     | Bajo     | No se usa en métricas                                                                                                      |
| `comuna_id`                                     | Sí          | `app_users.comuna_id`                                 | Bajo     | Derivaciones sugeridas                                                                                                     |
| `rubro_id`                                      | No          | `app_users.rubro_id`                                  | Bajo     | Segmentación, si hay grupos de 5 o más                                                                                     |
| `organizacion_id`, `cargo_id`                   | No          | `app_users.organizacion_id`, `app_users.cargo_id`     | Medio    | Segmentación por organización y cargo, solo con grupos de 5 o más (combinados con comuna pueden identificar a una persona) |
| `rango_edad`                                    | Sí          | `app_users.rango_edad`                                | Bajo     | Segmentación, si hay grupos de 5 o más                                                                                     |
| `hora_checkin`                                  | No          | `app_users.hora_checkin`                              | Bajo     | Contexto de adherencia                                                                                                     |
| `jornada_dias`, `jornada_inicio`, `jornada_fin` | No          | `app_users`                                           | Bajo     | **Denominador de U1** y minutos de R1 y R2                                                                                 |
| `consentimientos[]`                             | No          | `consentimientos` (con fecha)                         | Medio    | Contexto: quién autorizó IA y avisos                                                                                       |
| `politica_version`                              | Sí          | `app_users.politica_version` y `politica_aceptada_at` | —        | Constancia de aceptación                                                                                                   |
| `dispositivo_id`, `dispositivo_nombre`          | Sí          | `dispositivos` (identificador hasheado)               | Bajo     | Seguridad. No se usa en métricas                                                                                           |

La fecha de inscripción queda en `app_users.created_at`. **No existe** hoy la pregunta de primera consulta (cambio C1).

### 2.2 Durante el uso

| Acción en la app        | Ruta                                   | Qué se recibe                                                                                                                                          | Dónde queda                                         |
| ----------------------- | -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------- |
| Check-in diario         | `POST /check-ins`                      | `estado` (bien o mal), `motivo` (obligatorio con «mal»), `nota` (máx. 500; es la descripción del motivo: opcional, obligatoria si el motivo es «otro») | `check_ins` (estado, motivo, nota, `registrado_at`) |
| Editar perfil o jornada | `PATCH /perfil`                        | Alias, comuna, rubro, edad, hora, jornada, `pausado_hasta`                                                                                             | `app_users` (se sobrescribe, sin historial)         |
| Dar o retirar permisos  | `PUT/DELETE /consentimientos/{codigo}` | Código del permiso                                                                                                                                     | `consentimientos` (`otorgado_at`, `revocado_at`)    |
| Botón de ayuda          | `POST /ayuda`                          | Nada (solo la sesión)                                                                                                                                  | Abre un `caso` rojo y su evento                     |
| Chat de apoyo           | `POST /asistente/mensajes`             | Texto del mensaje. **Oculto en la app durante el piloto**                                                                                              | `mensajes_ia` (cifrado). El equipo no lo ve         |
| Pedir un profesional    | `POST /asistente/profesional`          | `modalidad` (en línea o presencial)                                                                                                                    | Abre un caso amarillo y su evento                   |
| Eliminar cuenta         | `DELETE /cuenta`                       | Código por correo                                                                                                                                      | `eliminado_at` en `app_users` e `identidades`       |

### 2.2 bis Lo que ve el panel a partir de esos check-ins

El módulo **Registro** del panel (`/panel/registro`) muestra, por persona y solo con su alias, los últimos siete días de respuestas y un color de seguimiento. Solo aparecen quienes dieron el permiso «compartir con el profesional» (`PANEL_REGISTRO_REQUIERE_CONSENTIMIENTO`). La lista no muestra las notas de los check-ins; el detalle de un caso muestra el registro semanal de la persona y la nota solo al profesional asignado. No agrega datos nuevos: reorganiza lo que ya llega por `POST /check-ins`.

**Periodo de prueba de las métricas.** El panel de métricas del piloto usa por defecto el periodo definido en el servidor: `PILOTO_INICIO` (fecha de inicio) y `PILOTO_DIAS` (duración; mínimo 7, es decir, desde una semana). Sin `PILOTO_INICIO` se miran los últimos `PILOTO_DIAS` días. Las fechas del filtro siguen pudiendo cambiarse en pantalla.

**Reconocimiento a la persona.** Cuando alguien acumula `RECONOCIMIENTO_DIAS` días laborales seguidos marcando «bien» (mínimo 3; por defecto 7), la respuesta de `POST /check-ins` y `GET /check-ins/hoy` incluye un mensaje de felicitación. No se guarda nada nuevo: se calcula con los check-ins existentes.

### 2.3 Lo que genera el servidor a partir de eso

| Dato derivado        | Cómo nace                                                 | Dónde queda                                                                   |
| -------------------- | --------------------------------------------------------- | ----------------------------------------------------------------------------- |
| Check-in **omitido** | A las 23:55, en días laborales de la persona sin check-in | `check_ins` con `estado = omitido`                                            |
| Caso amarillo o rojo | Triaje (tendencia, omitidos), botón de ayuda, chat, IA    | `casos`                                                                       |
| Línea de tiempo      | Cada acción sobre un caso                                 | `caso_eventos` (tipo, `detalle`, autor, destino, fecha)                       |
| Orientación de la IA | Tras un check-in, con consentimiento                      | `orientaciones_ia` (nivel sugerido, `estado_revision`, quién y cuándo revisó) |
| Llamada registrada   | El profesional, en un caso rojo                           | `llamadas_caso` (destinatario, detalle cifrado)                               |

### 2.4 Lo que la app **no** envía

Ubicación, contactos del teléfono, cámara, micrófono, tiempo de uso de pantallas ni telemetría. Tampoco se registran las notificaciones locales: el servidor no sabe si el recordatorio se mostró ni si se pulsó.

## 3. Ejemplos de lo que se recibe (datos ficticios)

Registro:

```
POST /api/v1/registro
{ "correo": "persona@ejemplo.test", "telefono": "+56 9 0000 0001", "codigo": "123456",
  "nombre_completo": "Persona Ficticia", "rut": "11.111.111-1", "alias": "persona_ejemplo",
  "comuna_id": 1, "rango_edad": "30-44", "rubro_id": 2,
  "jornada_dias": [1,2,3,4,5], "jornada_inicio": "08:00", "jornada_fin": "17:00",
  "consentimientos": ["compartir_profesional"], "politica_version": "1.3",
  "dispositivo_id": "dispositivo-ficticio-01", "dispositivo_nombre": "Teléfono de prueba" }
```

Check-in:

```
POST /api/v1/check-ins
{ "estado": "mal", "motivo": "sobrecarga_laboral", "nota": "Semana larga, poco sueño." }
```

Cómo queda en `check_ins` (columnas relevantes para métricas):

| app_user_id | estado  | motivo             | registrado_at       |
| ----------- | ------- | ------------------ | ------------------- |
| 14          | mal     | sobrecarga_laboral | 2027-03-08 16:42:10 |
| 14          | omitido |                    | 2027-03-09 23:55:01 |
| 14          | bien    |                    | 2027-03-10 16:30:55 |

Línea de tiempo de un caso (`caso_eventos`):

| caso_id | tipo     | creado           | Qué dice                                    |
| ------- | -------- | ---------------- | ------------------------------------------- |
| 7       | creado   | 2027-04-12 10:05 | Se abre el caso (amarillo)                  |
| 7       | tomado   | 2027-04-12 11:20 | Un profesional lo toma. **Base de R1 y R2** |
| 7       | derivado | 2027-04-13 09:00 | Derivado a la red pública                   |
| 7       | cerrado  | 2027-05-02 12:00 | Cierre                                      |

## 4. Qué métrica puede calcularse hoy

Estado: **Listo** = se puede calcular con lo que ya se guarda. **Parcial** = se puede con supuestos o reconstruyendo. **Falta** = requiere un cambio pendiente.

| ID  | Métrica                       | Datos que se necesitan                                                                | Dónde están                                                                                     | Estado                                               |
| --- | ----------------------------- | ------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- | ---------------------------------------------------- |
| U1  | Adherencia                    | Check-ins con estado distinto de omitido ÷ días laborales de cada persona             | `check_ins`, jornada en `app_users`                                                             | Parcial. Ver 5.1 y 5.2                               |
| U2  | Retención                     | Personas con al menos un check-in respondido en semanas 7 y 8 ÷ inscritas             | `check_ins`, `app_users.created_at`                                                             | Listo, si se fija la fecha de inicio del piloto      |
| U3  | Inscripción                   | Inscritas ÷ funcionarios invitados                                                    | Inscritas: `app_users`. **Invitados: no existe en el sistema**                                  | Parcial. El número de invitados lo aporta la escuela |
| R1  | Tiempo a contacto en rojo     | `casos.created_at` y el primer `tomado` o `llamada_registrada`, en minutos de jornada | `casos`, `caso_eventos`, `llamadas_caso`, `JornadaLaboral`                                      | Listo                                                |
| R2  | Tiempo a contacto en amarillo | Igual, en días hábiles                                                                | `casos`, `caso_eventos`                                                                         | Listo                                                |
| R3  | Carga del equipo              | Casos abiertos por profesional ÷ cupo, promedio semanal                               | `caso_eventos` (tomado, devuelto, reasignado, cerrado, reabierto), `profesionales.limite_casos` | Parcial. Ver 5.3                                     |
| E1  | Primera consulta              | Respuesta a "¿has consultado antes?" de quienes tienen caso                           | No existe                                                                                       | **Falta (C1)**                                       |
| E2  | Evolución tras la atención    | % de días "bien" 4 semanas antes y después del caso                                   | `check_ins`, `casos`                                                                            | Parcial. Ver 5.4                                     |
| E3  | Cambio en el cuestionario     | Puntaje de cierre menos puntaje de inicio                                             | No existe                                                                                       | **Falta (C4)**                                       |
| E4  | Derivaciones concretadas      | Resultado "llegó", "no llegó" o "no se sabe"                                          | No existe                                                                                       | **Falta (C2)**                                       |
| IA  | Coincidencia IA y profesional | Orientaciones confirmadas ÷ revisadas                                                 | `orientaciones_ia.estado_revision`                                                              | Listo (sin meta)                                     |

## 5. Vacíos y decisiones antes de medir

### 5.1 Check-in omitido y respuesta tardía (resuelto)

El sistema crea la fila `omitido` a las 23:55. Antes, si la persona respondía entre las 23:55 y las 24:00, esa fila se **reescribía** y se perdía el dato. (Una respuesta al día siguiente nunca lo afectó: crea su propia fila.) Ahora el omitido **se conserva** y la respuesta se agrega como otra fila.

Para métricas: un día "omitido y respondido tarde" es el que tiene ambas filas. El triaje ignora ese omitido (`CheckIn::vigentes`), así que no corta rachas ni suma a "3 omitidos seguidos". Decisión pendiente: si U1 cuenta esos días como respondidos (hoy se pueden distinguir).

### 5.1b Apertura, cierre y rojos con hora exacta (resuelto)

`casos.abierto_at` guarda fecha y hora exactas de la emisión del caso (en un rojo, el momento de la señal; no cambia aunque se reabra). `casos.cerrado_at` guarda el cierre. `casos.resuelto_verde` marca "verde" al cerrar y vuelve a falso al reabrir. Con esto el día del caso (5.4) queda definible: apertura o cierre, a elegir.

### 5.2 La jornada no tiene historial

`jornada_dias`, `jornada_inicio` y `jornada_fin` se sobrescriben al editar el perfil. U1, R1 y R2 usan la jornada de cada persona, así que si alguien la cambia durante el piloto, el cálculo del pasado usaría la jornada nueva. Opciones: ignorarlo (riesgo bajo si pocos la cambian), registrar los cambios, o congelar la jornada al inicio. También afecta `pausado_hasta`.

### 5.3 La carga del equipo no tiene registro semanal

R3 pide el promedio semanal de casos abiertos por profesional. Hoy solo se guarda el estado actual (`casos.asignado_a`, `limite_casos`). Se puede reconstruir desde `caso_eventos`, pero el cupo también se sobrescribe. Recomendación: que `piloto:metricas` reconstruya desde los eventos y que el cupo de cada profesional quede fijado por escrito al inicio.

### 5.4 E2 necesita fijar el "día del caso"

La fórmula compara 4 semanas antes y 4 semanas después del caso. Falta definir si es la apertura o el cierre. Además, los casos abiertos en las últimas 4 semanas del piloto no tendrán "después" completo y deben excluirse. Y quienes se inscriben tarde no tendrán 4 semanas "antes".

### 5.5 U2 y la línea base necesitan una fecha de inicio

"Semanas 7 y 8" y "semanas 1 y 2" dependen del inicio del piloto, que el sistema no guarda. El comando de métricas recibirá `--desde`, que haría de semana 1. La línea base de C3 se contará desde el registro de cada persona, y esas dos referencias pueden no coincidir para quien se inscribe tarde.

### 5.6 Un rojo sin contacto: el reloj de R1

R1 debe cortar a "100 % en 30 minutos" dentro de la jornada. El caso rojo por botón de ayuda solo se abre dentro de la jornada de la persona, pero un rojo por tendencia puede abrirse por la noche. Hay que definir desde cuándo corre el reloj en ese caso.

### 5.7 Otros datos útiles que hoy no se capturan

- Si el recordatorio local de la app ayudó a responder (no hay registro en el servidor).
- Motivo de abandono: el plan lo resuelve con entrevistas, no con datos.
- Primera y última actividad de cada persona: solo existe `dispositivos.ultimo_acceso_at` (el último acceso, sin historial).

## 6. Cómo se compararán los datos

| Comparación                         | Datos                                                | Estado                                   |
| ----------------------------------- | ---------------------------------------------------- | ---------------------------------------- |
| Persona contra su línea base        | Check-ins de semanas 1 y 2 contra los últimos 7 días | Listo tras C3                            |
| Antes contra después de la atención | Días "bien" antes y después de un caso (E2)          | Parcial, ver 5.4                         |
| Inicio contra cierre                | Cuestionario (E3)                                    | Falta C4                                 |
| Contra una meta acordada            | U1, U2, R1, R2 y R3                                  | Listo, con los supuestos de la sección 5 |
| IA contra profesional               | `orientaciones_ia`                                   | Listo, solo informativo                  |
| Escuela contra sí misma             | Licencias de 2026                                    | Dato externo, solo contexto              |

## 7. Privacidad de la medición

- Las métricas se entregan solo como totales y proporciones; ningún resultado muestra alias, `codigo_interno` ni filas por persona.
- Si un numerador o denominador tiene menos de 5 personas, se muestra "< 5".
- La nota del check-in, el chat con la IA y las notas clínicas **no entran en ninguna métrica**.
- El nuevo dato `consulto_antes` (C1) y las respuestas del cuestionario (C4) son datos de salud: requieren actualizar la política de privacidad y el consentimiento del piloto antes de recolectarlos.

## 8. Próximos pasos sugeridos

1. Decidir los puntos 5.1 a 5.6 con el equipo psicológico e informático.
2. Construir C1 a C4, que agregan los datos que hoy faltan.
3. Construir `piloto:metricas` (C5) con estas definiciones.
4. Probar el comando con datos ficticios que simulen 12 semanas.
5. Revisar con la escuela solo los totales de ejemplo antes de la Puerta 1.
