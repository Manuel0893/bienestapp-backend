## 1. Propósito y notación

Este documento muestra la estructura de clases del backend de Bienestapp: los modelos de dominio con sus atributos y relaciones, los enums, y la capa de servicios con sus dependencias. Los diagramas se generaron a partir del código real (reflexión sobre los modelos de Eloquent y sus constructores), no a mano, por lo que reflejan el estado del 23 de noviembre de 2026.

| Símbolo                          | Significado                                                                                  |
| -------------------------------- | -------------------------------------------------------------------------------------------- |
| `1 — *`                          | Uno a muchos (`HasMany` / `BelongsTo`)                                                       |
| `* — *`                          | Muchos a muchos (`BelongsToMany`, con tabla intermedia)                                      |
| `1 — 0..1`                       | Uno a uno opcional (`HasOne`)                                                                |
| Línea roja discontinua           | Vínculo **sin** relación Eloquent: `AppUser` e `Identidad` se unen solo por `codigo_interno` |
| `(cifrado)`                      | Campo con cast `encrypted`: se guarda cifrado y se oculta al serializar                      |
| `(hash)`                         | Campo que guarda un HMAC y no el valor original                                              |
| Flecha de punta abierta          | Dependencia inyectada por constructor                                                        |
| Flecha discontinua con triángulo | Implementa una interfaz                                                                      |

Cada modelo declara `protected $table` con nombre en español. En los diagramas, el nombre de la tabla aparece bajo el de la clase. Por simplicidad se omiten `created_at`, `updated_at` y las columnas internas de autenticación.

## 2. Vista general del dominio

Los 24 modelos se agrupan en cinco áreas. El diagrama muestra solo las clases y sus relaciones.

![Vista general de los modelos de dominio](diagramas/general.png)

La decisión de diseño más importante es la separación de la identidad: `Identidad` (teléfono, nombre y RUT cifrados) no tiene ninguna relación de Eloquent con `AppUser`. El perfil seudónimo de la persona y su identidad real solo se pueden unir de forma deliberada, por `codigo_interno`, y esa unión solo ocurre en el protocolo de emergencia, que queda registrado en la línea de tiempo del caso.

## 3. Catálogos

Datos de referencia que usan el registro, el triaje y las derivaciones. `Comuna` se relaciona con `DestinoDerivacion` para sugerir a dónde derivar según dónde vive la persona.

![Modelos de catálogo](diagramas/catalogos.png)

| Clase                | Tabla                  | Descripción                                                                             |
| -------------------- | ---------------------- | --------------------------------------------------------------------------------------- |
| `Region`             | `regiones`             | Regiones de Chile                                                                       |
| `Comuna`             | `comunas`              | Comunas; pertenece a una región                                                         |
| `Rubro`              | `rubros`               | Rubro laboral de la persona                                                             |
| `TipoConsentimiento` | `tipos_consentimiento` | Permisos que la persona puede dar (alertar contactos, usar IA, identidad en emergencia) |
| `Motivo`             | `motivos`              | Razones por las que se abre un caso                                                     |
| `DestinoDerivacion`  | `destinos_derivacion`  | Mutual, red pública y líneas de ayuda                                                   |

## 4. Personas de la app

Todo lo que pertenece a la persona trabajadora. `AppUser` es el centro: concentra check-ins, consentimientos, dispositivos, contactos, casos y conversaciones.

![Modelos de personas de la app](diagramas/personas.png)

| Clase            | Tabla             | Descripción                                                                                      |
| ---------------- | ----------------- | ------------------------------------------------------------------------------------------------ |
| `AppUser`        | `app_users`       | Perfil seudónimo (alias, comuna, jornada). Su `codigo_interno` es un UUID generado en `booted()` |
| `Identidad`      | `identidades`     | Teléfono, nombre y RUT cifrados; separada de `AppUser`                                           |
| `Dispositivo`    | `dispositivos`    | Teléfonos desde los que se ha iniciado sesión (identificador hasheado)                           |
| `Consentimiento` | `consentimientos` | Permiso otorgado o revocado; el historial se conserva                                            |
| `Contacto`       | `contactos`       | Contacto de confianza (teléfono cifrado); máximo 3 por persona                                   |
| `CheckIn`        | `check_ins`       | Estado del día y nota opcional                                                                   |
| `OtpCodigo`      | `otp_codigos`     | Código de un solo uso (solo su hash); sin relaciones                                             |
| `PurgaCuenta`    | `purgas_cuentas`  | Auditoría de purgas; sin datos de personas                                                       |

## 5. Equipo profesional y casos

`User` es el usuario del panel. Su ficha `Profesional` (supervisor o no, límite de casos) habilita el acceso. Un `Caso` pertenece a una persona de la app y puede estar asignado a un `User`. Cada cambio queda como `CasoEvento`.

![Modelos del equipo profesional y de los casos](diagramas/casos.png)

Regla de integridad: `casos.estado` y `casos.asignado_a` solo se modifican en la misma transacción que crea el `CasoEvento` correspondiente. Por eso la línea de tiempo nunca queda desincronizada del caso.

## 6. Inteligencia artificial

La orientación de apoyo (fase 1) se asocia a un caso y a un check-in y debe ser revisada por un profesional. El chat de apoyo (fase 2) es una conversación privada de la persona que el equipo no lee.

![Modelos de inteligencia artificial](diagramas/ia.png)

## 7. Enums

Estados y categorías son enums de PHP respaldados por string, en `app/Enums`.

| Enum                        | Valores                                                                                                                                                                           |
| --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `EstadoCheckIn`             | bien, mal, omitido (cansado, mal_emocional y mal_fisico: solo registros anteriores)                                                                                               |
| `NivelCaso`                 | amarillo, rojo                                                                                                                                                                    |
| `EstadoCaso`                | nuevo, en_contacto, en_seguimiento, derivado, cerrado                                                                                                                             |
| `TipoEventoCaso`            | creado, tomado, devuelto, reclasificado, derivado, seguimiento_iniciado, identidad_consultada, contactos_alertados, reabierto, reasignado, llamada_registrada, tema_chat, cerrado |
| `TipoDestino`               | mutual, red_publica, linea_ayuda, otro                                                                                                                                            |
| `DestinatarioLlamada`       | persona, achs, mutual, ist, otro                                                                                                                                                  |
| `RangoEdad`                 | 18-29, 30-44, 45-59, 60+                                                                                                                                                          |
| `RolTurno`                  | titular, respaldo                                                                                                                                                                 |
| `NivelOrientacion`          | verde, amarillo, rojo                                                                                                                                                             |
| `EstadoRevisionOrientacion` | pendiente, confirmada, descartada                                                                                                                                                 |
| `RolMensajeIa`              | usuario, asistente                                                                                                                                                                |
| `ModalidadAtencion`         | en_linea, presencial                                                                                                                                                              |
| `TemaChat`                  | sueno, carga_laboral, conflicto_laboral, familia, animo_bajo, ansiedad, dolor_fisico, economico, aislamiento                                                                      |

## 8. Capa de servicios

La lógica de negocio vive en `app/Services`. Los controladores son delgados y delegan. Las dependencias se inyectan por constructor.

![Servicios, interfaces y sus dependencias](diagramas/servicios.png)

### 8.1 Interfaces y patrón de estrategia

Los proveedores externos se esconden detrás de interfaces en `app/Contracts`, de modo que se pueden cambiar sin tocar la lógica ni las pruebas.

| Interfaz      | Implementaciones                                                    | Para qué                          |
| ------------- | ------------------------------------------------------------------- | --------------------------------- |
| `ProveedorIa` | `BedrockProveedorIa` (Amazon Bedrock) y `LogProveedorIa` (simulado) | Generar orientaciones y conversar |

### 8.2 Responsabilidades

| Servicio                                          | Responsabilidad                                                             |
| ------------------------------------------------- | --------------------------------------------------------------------------- |
| `TriajeService`                                   | Evalúa los check-ins y abre o escala casos                                  |
| `CasoService`                                     | Todas las transiciones del caso, cada una con su evento, en una transacción |
| `CheckInService`                                  | Registra check-ins y omitidos y dispara el triaje                           |
| `ConsentimientoService`                           | Otorga, revoca y consulta permisos                                          |
| `OtpService`                                      | Genera y verifica códigos OTP y emite la sesión                             |
| `RegistroUsuarioService`                          | Registro desde la app y consulta de identidad en emergencia                 |
| `AsistenteService`                                | Chat de apoyo con IA y señales de riesgo                                    |
| `OrientacionService`                              | Orientación de apoyo para el profesional                                    |
| `ProfesionalService`                              | Guardia, casos abiertos y cupo                                              |
| `DerivacionService`                               | Destinos sugeridos según la comuna                                          |
| `ResumenPanelService`, `EstadisticasPanelService` | Datos del dashboard                                                         |
| `EliminacionCuentaService`, `PurgaDatosService`   | Borrado lógico y purga definitiva                                           |
| `JornadaLaboral`                                  | Cálculos de días y horarios de la jornada                                   |
| `Anonimizador`                                    | Quita RUT, teléfonos y correos antes de enviar texto a la IA                |

## 9. Controladores, políticas y trabajos

![Controladores, políticas, trabajos y su relación con los servicios](diagramas/capas.png)

| Capa                              | Clases                                                                                                                                                                                                                                       |
| --------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Controladores de la app (`Api`)   | `AccesoDemoController`, `AsistenteController`, `AyudaController`, `CatalogoController`, `CheckInController`, `ConsentimientoController`, `ContactoController`, `CuentaController`, `OtpController`, `PerfilController`, `RegistroController` |
| Controladores del panel (`Panel`) | `CasoAccionController`, `CasoController`, `CasoIdentidadController`, `DashboardController`, `LlamadaCasoController`, `NotaClinicaController`, `OrientacionIaController`, `TurnoController`                                                   |
| Políticas                         | `CasoPolicy`, `TurnoPolicy`, `OrientacionIaPolicy`                                                                                                                                                                                           |
| Trabajos en cola                  | `AlertarContactosDeConfianza` (3 reintentos), `GenerarOrientacionIa`                                                                                                                                                                         |
| Comandos                          | `RegistrarCheckInsOmitidos`, `LimpiarCodigosOtp`, `PurgarCuentasEliminadas`                                                                                                                                                                  |

## 10. Notas de mantenimiento

- Los diagramas se regeneran con Graphviz a partir de los archivos `.dot` en `docs/diagramas/`. Los datos salen de la reflexión de los modelos; si cambia el esquema, hay que volver a generarlos.
- Los modelos `User` y `Profesional` son del equipo de profesionales y no tienen relación con `AppUser`, salvo a través de `Caso`.
- Hay 24 modelos; el plan de trabajo menciona 19 y está desactualizado.
