## 1. Resumen ejecutivo

Este documento recoge la estrategia, el alcance, los casos de prueba y los resultados de la verificación automatizada del backend de Bienestapp (API de la app móvil y dashboard de monitoreo). Sigue la estructura habitual de un plan de pruebas (inspirada en ISO/IEC/IEEE 29119 e IEEE 829) y la terminología del ISTQB.

**Resultado de la última ejecución (5 de diciembre de 2026; los casos CP-316 a CP-331 de ejecuciones anteriores no están listados en el Anexo A, y los CP-332 a CP-360, de esta ejecución, sí; el resto de los 375 casos no tiene fila propia):** 375 de 375 casos aprobados, 0 fallidos, 0 omitidos, 1.930 aserciones, 50 segundos. Se ejecutó la suite completa de Pest.

**Lo que sí cubre:** el backend Laravel (modelos, servicios, políticas de acceso, API móvil, controladores del panel, comandos programados, trabajos en cola) con datos ficticios.

**Lo que no cubre todavía:** la interfaz React del dashboard, la app móvil de Expo, las notificaciones en un teléfono real, el rendimiento y la carga, la accesibilidad y las pruebas de penetración. Está detallado en la sección 9.

## 2. Alcance

### 2.1 Dentro del alcance

- API móvil `/api/v1`: registro y acceso por código por correo, check-in, perfil, consentimientos, botón de ayuda, chat de apoyo con IA, eliminación de cuenta.
- Dashboard de profesionales: bandeja y detalle de casos, acciones sobre casos, protocolo de emergencia, llamadas, notas clínicas, turnos, estadísticas, orientación de la IA.
- Reglas de negocio: triaje, jornada laboral, cupo de casos, escalamiento, alertas a contactos.
- Seguridad y privacidad: cifrado de campos sensibles, separación de identidad, autorización por rol, límites de intentos, borrado y purga.
- Tareas programadas y trabajos en cola.

### 2.2 Fuera del alcance de esta ejecución

- Pruebas de la interfaz React del dashboard (no hay pruebas de componentes ni de extremo a extremo con navegador).
- Pruebas de la app móvil `bienestapp-movil` (otro repositorio).
- Proveedor real de correo (SMTP) y Amazon Bedrock: se prueban con implementaciones simuladas (`log`).
- Pruebas de rendimiento, carga, accesibilidad y penetración.

## 3. Estrategia de pruebas

### 3.1 Enfoque

- **Automatización primero:** todo el comportamiento del backend se verifica con pruebas Pest que se ejecutan en menos de 30 segundos, de modo que pueden correrse antes de cada cambio.
- **Basado en riesgo:** se priorizó lo que más daño causaría si falla: casos rojos sin atender, filtración de identidad, acceso de un profesional a casos ajenos, alertas duplicadas y datos personales sin cifrar.
- **Caja negra sobre la API y el panel:** las pruebas llaman a las rutas HTTP como lo haría un cliente real y comprueban respuestas y efectos en la base de datos.
- **Caja blanca en servicios y modelos:** se verifican transiciones de estado, transacciones y reglas internas.

### 3.2 Niveles y tipos de prueba

| Nivel                           | Qué verifica                                                                     | Herramienta                             |
| ------------------------------- | -------------------------------------------------------------------------------- | --------------------------------------- |
| Unitaria                        | Una función aislada (hoy solo una prueba de ejemplo)                             | Pest                                    |
| Integración (servicio y modelo) | Servicios con base de datos real, relaciones, casts y cifrado                    | Pest con `RefreshDatabase`              |
| Integración (API y web)         | Rutas HTTP completas con autenticación, validación y autorización                | Pest, cliente HTTP de Laravel           |
| Sistema y aceptación            | Flujos de punta a punta (por ejemplo, botón de ayuda hasta el aviso al contacto) | Pest (algunos casos) y pruebas manuales |

Tipos de prueba aplicados: funcionales, de seguridad y privacidad, de regresión (la suite completa corre en cada cambio), de validación de entradas y de casos borde. Las pruebas de rendimiento, usabilidad y compatibilidad quedan pendientes.

### 3.3 Técnicas de diseño de casos

- **Particiones de equivalencia y valores límite:** máximo de 3 contactos, máximo de 5 intentos de OTP, máximo de 30 mensajes diarios, jornada mínima de una hora, 3 días «mal» en una ventana de 7 y 5 check-ins seguidos en el triaje.
- **Tablas de decisión:** quién puede ejecutar cada acción sobre un caso según su rol, el estado y el nivel (`CasoPolicy`).
- **Transición de estados:** ciclo `nuevo → en_contacto → en_seguimiento → derivado → cerrado` y reapertura.
- **Pruebas negativas:** entradas inválidas, sesión ausente, recursos ajenos (404) y acciones no permitidas (403).
- **Adivinación de errores:** carreras, doble pulsación del botón de ayuda, reintentos de trabajos, enlaces vencidos o inventados.

## 4. Entorno de pruebas

| Elemento              | Valor                                                                                                                      |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| Lenguaje y versión    | PHP 8.5.12                                                                                                                 |
| Framework             | Laravel ^13.17                                                                                                             |
| Ejecutor              | Pest ^5.3 sobre PHPUnit 13.4.5                                                                                             |
| Base de datos         | MySQL, base separada `testing` (no la de desarrollo `db_bienestapp_prot`), reiniciada en cada prueba con `RefreshDatabase` |
| Colas                 | `sync` (los trabajos se ejecutan al instante)                                                                              |
| Correo, caché, sesión | `array` (en memoria)                                                                                                       |
| Correo                | `MAIL_MAILER=array` en pruebas; no se envían correos reales                                                                |
| IA                    | Proveedor simulado; no se llama a Amazon Bedrock                                                                           |
| `OTP_PEPPER`          | Valor propio de pruebas                                                                                                    |
| Acceso demo           | Desactivado (`ACCESO_DEMO=false`), salvo en las pruebas que lo habilitan a propósito                                       |

Variables definidas en `phpunit.xml`. Comando de ejecución:

```
vendor/bin/pest                       # suite completa
vendor/bin/pest --filter="nombre"     # un caso
php artisan test --compact tests/Feature/Panel
```

### 4.1 Datos de prueba

- Solo **datos ficticios** generados con factories y seeders (`CatalogosSeeder`, `UserSeeder`, `DemoSeeder`, `UsuarioMovilSeeder`). Nunca datos reales de personas, conforme a las reglas del proyecto.
- Cada prueba parte de una base limpia; no hay dependencia entre pruebas.
- Los teléfonos, RUT y nombres son inventados.

## 5. Criterios de entrada, salida y suspensión

| Criterio            | Definición                                                                                                                            |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| Entrada             | El código compila, las migraciones corren y la base de pruebas está disponible.                                                       |
| Salida (aprobación) | 100 % de los casos aprobados; ningún defecto crítico o alto abierto; todo cambio de comportamiento con su prueba nueva o actualizada. |
| Suspensión          | Falla la migración de la base de pruebas, o falla más de una prueba por la misma causa raíz de entorno.                               |
| Reanudación         | Se corrige el entorno o la causa raíz y se vuelve a ejecutar la suite completa.                                                       |

## 6. Resultados de la ejecución

| Indicador                                                                   | Valor       |
| --------------------------------------------------------------------------- | ----------- |
| Archivos de prueba                                                          | 42          |
| Casos de prueba                                                             | 375         |
| Aprobados                                                                   | 375         |
| Fallidos                                                                    | 0           |
| Omitidos                                                                    | 0           |
| Aserciones                                                                  | 1.681       |
| Duración                                                                    | 28 segundos |
| Casos con foco en seguridad o privacidad (clasificación por palabras clave) | 87 (28 %)   |
| Casos negativos o de borde (clasificación por palabras clave)               | 171 (54 %)  |

> La clasificación por palabras clave se hizo automáticamente a partir del nombre de cada prueba; es una estimación, no una auditoría manual.

### 6.1 Resultados por módulo

| Módulo                       | Archivos | Casos | OK  | Nivel                                   |
| ---------------------------- | -------- | ----- | --- | --------------------------------------- |
| Panel de casos               | 5        | 48    | 48  | Integración (web)                       |
| Orientación IA (fase 1)      | 2        | 35    | 35  | Integración, Integración (web)          |
| API móvil                    | 1        | 33    | 33  | Integración (API)                       |
| Registro del panel           | 1        | 6     | 6   | Integración (web)                       |
| Autenticación OTP            | 3        | 27    | 27  | Integración (API), Integración (modelo) |
| Autenticación web (Fortify)  | 7        | 26    | 26  | Integración (web)                       |
| Chat de apoyo IA             | 1        | 22    | 22  | Integración                             |
| Privacidad y derechos        | 3        | 22    | 22  | Integración, Integración (servicio)     |
| Dashboard                    | 3        | 18    | 18  | Integración (web)                       |
| Servicios de casos           | 2        | 18    | 18  | Integración (servicio)                  |
| Triaje                       | 1        | 10    | 10  | Integración (servicio)                  |
| Configuración de cuenta      | 2        | 10    | 10  | Integración (web)                       |
| Guardia y turnos             | 1        | 9     | 9   | Integración (web)                       |
| Autorización                 | 1        | 8     | 8   | Integración                             |
| Tareas programadas           | 1        | 8     | 8   | Integración                             |
| Modelo de datos              | 1        | 8     | 8   | Integración (modelo)                    |
| Jornada laboral              | 1        | 4     | 4   | Integración                             |
| Humo                         | 2        | 2     | 2   | Integración (web), Unitaria             |
| Otros módulos no desglosados | 4        | 31    | 31  | Integración                             |

### 6.2 Observaciones de la ejecución

- El ejecutor emitió un aviso de configuración: las opciones `--no-output` y `--testdox` no pueden combinarse. No afecta los resultados; proviene de cómo está configurado el script de pruebas.
- El plan de trabajo (`docs/plan-modelos.md`) indicaba 292 pruebas; la suite actual tiene 375. Conviene actualizar esa cifra.
- No se midió cobertura de código: el entorno no tiene Xdebug ni PCOV instalados.

## 7. Matriz de trazabilidad

Relaciona cada requisito funcional con los archivos de prueba que lo verifican. Los identificadores RF son de este documento.

| ID    | Requisito                                                            | Pruebas que lo verifican                                             |
| ----- | -------------------------------------------------------------------- | -------------------------------------------------------------------- |
| RF-01 | Registro con código por correo, identidad separada y consentimientos | Api/ApiMovilTest, ModelosBackendTest                                 |
| RF-02 | Login por OTP con límites e intentos                                 | AutenticacionApiTest, LoginOtpTest, ModelosOtpTest                   |
| RF-03 | Check-in diario (uno por día, sin revelar el triaje)                 | Api/ApiMovilTest, ComandosProgramadosTest                            |
| RF-04 | Triaje: tendencia de ánimo y omitidos                                | Services/TriajeServiceTest                                           |
| RF-05 | Ciclo de vida del caso con eventos transaccionales                   | Services/CasoServiceTest, Panel/CasoAccionesTest                     |
| RF-06 | Autorización por rol sobre casos                                     | CasoPolicyTest, Panel/CasoPanelTest, Panel/CasoSupervisorTest        |
| RF-07 | Protocolo de emergencia (identidad real)                             | Panel/CasoIdentidadTest, Services/PrivacidadServiceTest              |
| RF-08 | Registro de llamadas en casos rojos                                  | Panel/LlamadaCasoTest                                                |
| RF-09 | Botón de ayuda inmediata                                             | Api/ApiMovilTest                                                     |
| RF-10 | Retirado el 3 dic 2026: contactos de confianza y avisos              | (módulo eliminado)                                                   |
| RF-12 | Jornada laboral como alcance del seguimiento                         | JornadaLaboralTest, Api/ApiMovilTest                                 |
| RF-13 | Dashboard del profesional y vista de supervisor                      | Panel/DashboardPanelTest, Panel/EstadisticasPanelTest, DashboardTest |
| RF-14 | Guardia y turnos                                                     | Panel/TurnoPanelTest, Services/GuardiaYDerivacionTest                |
| RF-15 | Derivación según la comuna                                           | Services/GuardiaYDerivacionTest, Panel/CasoAccionesTest              |
| RF-16 | Orientación de apoyo con IA (confirmar o descartar)                  | OrientacionIaTest, Panel/OrientacionIaPanelTest                      |
| RF-17 | Chat de apoyo con IA y señales de riesgo                             | AsistenteIaTest                                                      |
| RF-18 | Eliminación de cuenta y purga definitiva                             | EliminacionCuentaTest, PurgaDatosTest                                |
| RF-19 | Consentimientos otorgar y revocar                                    | Api/ApiMovilTest, Services/PrivacidadServiceTest                     |
| RF-20 | Aceptación versionada de la política de privacidad                   | Api/ApiMovilTest                                                     |
| RF-21 | Tareas programadas (omitidos, limpieza)                              | ComandosProgramadosTest                                              |
| RF-22 | Autenticación y configuración del profesional (web)                  | Auth/_, Settings/_                                                   |
| RF-23 | Acceso demo solo en desarrollo                                       | Api/ApiMovilTest                                                     |

## 8. Cobertura de riesgos de seguridad y privacidad

| Riesgo                                   | Control verificado                                                                                                     | Dónde se prueba                             |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- | ------------------------------------------- |
| Filtración de identidad real             | Identidad separada de `app_users`; solo se une por `codigo_interno`; consulta solo en caso rojo, con motivo y registro | ModelosBackendTest, Panel/CasoIdentidadTest |
| Datos sensibles legibles en la base      | Campos con cast `encrypted` y ocultos en la serialización                                                              | ModelosBackendTest, Api/ApiMovilTest        |
| Enumeración de cuentas                   | Mismas respuestas para teléfono conocido y desconocido; mismo 422 en registro                                          | AutenticacionApiTest, Api/ApiMovilTest      |
| Fuerza bruta sobre el OTP                | Máximo de intentos, vencimiento, un solo uso y límites por teléfono e IP                                               | LoginOtpTest                                |
| Acceso a datos ajenos                    | Contactos y recursos de otra persona dan 404; rutas privadas exigen token                                              | Api/ApiMovilTest                            |
| Acceso indebido a casos                  | Política por rol, asignación y estado                                                                                  | CasoPolicyTest, Panel/*                     |
| Lectura de notas clínicas ajenas         | Solo el asignado las ve, incluso un supervisor                                                                         | Panel/CasoSupervisorTest                    |
| Alertas duplicadas o filtradas           | Retirado: ya no se avisa a terceros (módulo de contactos eliminado)                                                    | —                                           |
| La IA recibe datos personales            | Anonimización y exclusión de nombre, alias y teléfono                                                                  | OrientacionIaTest, AsistenteIaTest          |
| La IA decide por sí sola                 | Solo sube hasta amarillo; el profesional confirma o descarta                                                           | OrientacionIaTest                           |
| Acceso demo en producción                | Responde 404 aunque esté activado                                                                                      | Api/ApiMovilTest                            |
| Datos personales tras eliminar la cuenta | Borrado lógico y purga auditada                                                                                        | EliminacionCuentaTest, PurgaDatosTest       |

## 9. Brechas y recomendaciones

| Prioridad | Brecha                                                                              | Recomendación                                                                                                                                   |
| --------- | ----------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| Alta      | No hay pruebas de la interfaz del dashboard (React)                                 | Agregar pruebas de componentes y un flujo de extremo a extremo con navegador para tomar un caso, registrar una llamada y consultar la identidad |
| Alta      | Notificaciones locales de la app sin probar en un teléfono real (consta en el plan) | Ejecutar un plan de pruebas manuales en Android e iOS                                                                                           |
| Alta      | Triaje con umbrales provisionales                                                   | Revisar los casos de prueba junto con el equipo psicológico antes del piloto                                                                    |
| Media     | Sin medición de cobertura                                                           | Instalar PCOV o Xdebug y fijar un mínimo, por ejemplo 80 % en `app/Services` y `app/Policies`                                                   |
| Media     | Sin pruebas de rendimiento ni de carga                                              | Medir la bandeja y el dashboard con miles de casos y check-ins                                                                                  |
| Media     | IA solo simulada y correo sin proveedor real                                        | Pruebas de contrato con los proveedores reales en un entorno de staging                                                                         |
| Media     | Sin pruebas de seguridad dinámicas                                                  | Revisión de penetración antes de publicar, con foco en OTP, sesiones y autorización                                                             |
| Baja      | Aviso de configuración `--no-output` con `--testdox`                                | Ajustar el script de pruebas                                                                                                                    |
| Baja      | Pruebas manuales no documentadas                                                    | Registrar los casos manuales en una hoja con pasos, datos y resultado esperado                                                                  |

## 10. Gestión de defectos

- **Defectos abiertos tras esta ejecución:** ninguno detectado por la suite automatizada.
- **Severidad:** crítica (pérdida de datos, exposición de identidad o un caso rojo sin atender), alta (una función clave no opera), media (falla con alternativa) y baja (cosmética).
- **Flujo:** detectar, registrar con pasos para reproducir y el resultado esperado y el obtenido, corregir, escribir una prueba de regresión que falle antes de la corrección, verificar con la suite completa y cerrar.
- No existe aún un sistema de seguimiento de defectos; se recomienda usar issues del repositorio.

## 11. Conclusión

El backend cumple los criterios de salida definidos: 375 de 375 casos aprobados y todos los controles de seguridad y privacidad críticos tienen prueba automatizada. Para llegar al piloto faltan principalmente las pruebas de la interfaz, las pruebas en teléfonos reales, la validación psicológica de los umbrales y la medición de cobertura.

# Anexo A. Catálogo de casos de prueba

Cada caso es una prueba Pest. El resultado es el de la ejecución del 23 de noviembre de 2026. Foco: S = seguridad o privacidad, F = funcional. Tipo: N = negativo o borde, H = camino feliz.

## Contactos de confianza — retirado

El módulo (`AlertaContactosTest.php`, CP-001 a CP-012) se eliminó el 3 de diciembre de 2026 junto con el envío de SMS. Sus casos ya no existen en la suite.

## API móvil — `Api/ApiMovilTest.php`

Nivel: Integración (API). Cubre: Registro, check-in, perfil, consentimientos, contactos, botón de ayuda, jornada laboral, acceso demo, política.

| ID     | Caso de prueba                                                                               | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-013 | los catalogos son publicos y no incluyen el estado omitido                                   | F    | N    | Aprobado  |
| CP-014 | el registro completo crea cuenta, identidad separada, consentimiento y sesion                | S    | H    | Aprobado  |
| CP-015 | registrarse con un telefono ya registrado falla igual que con un codigo malo                 | F    | N    | Aprobado  |
| CP-016 | el registro valida comuna, edad y consentimientos                                            | F    | H    | Aprobado  |
| CP-017 | el check-in se registra una vez al dia y no devuelve el resultado del triaje                 | S    | N    | Aprobado  |
| CP-018 | el check-in rechaza omitido y estados desconocidos                                           | F    | N    | Aprobado  |
| CP-019 | un omitido del sistema cuenta como no respondido y el usuario puede responder                | F    | N    | Aprobado  |
| CP-020 | el historial solo trae los ultimos 30 dias del propio usuario                                | F    | H    | Aprobado  |
| CP-021 | el perfil se actualiza parcialmente y no expone identificadores                              | S    | N    | Aprobado  |
| CP-022 | los consentimientos se otorgan, revocan y listan                                             | F    | H    | Aprobado  |
| CP-023 | los contactos se crean cifrados, no devuelven el telefono y tienen un maximo                 | S    | N    | Aprobado  |
| CP-024 | un usuario no puede borrar contactos de otro                                                 | F    | N    | Aprobado  |
| CP-025 | todas las rutas privadas exigen token                                                        | S    | N    | Aprobado  |
| CP-026 | el boton de ayuda abre un caso rojo y entrega los numeros de ayuda                           | F    | H    | Aprobado  |
| CP-027 | pulsar ayuda varias veces no duplica el caso y escala uno amarillo                           | F    | N    | Aprobado  |
| CP-028 | si el caso no se puede registrar igual recibe los numeros y se le dice la verdad             | F    | N    | Aprobado  |
| CP-029 | el boton de ayuda exige sesion                                                               | S    | N    | Aprobado  |
| CP-030 | fuera de la jornada laboral el boton de ayuda no esta disponible y no abre ningun caso       | F    | N    | Aprobado  |
| CP-031 | la jornada es propia de cada persona: con otro horario el boton cambia de disponibilidad     | F    | H    | Aprobado  |
| CP-032 | el perfil informa la jornada y si la ayuda esta disponible ahora                             | F    | H    | Aprobado  |
| CP-033 | la jornada se edita y la hora del check-in debe caer dentro de ella                          | F    | H    | Aprobado  |
| CP-034 | el registro admite una jornada propia y fija una hora de check-in por defecto dentro de ella | F    | H    | Aprobado  |
| CP-035 | el registro rechaza una hora de check-in fuera de la jornada                                 | F    | N    | Aprobado  |
| CP-036 | con AYUDA_SOLO_EN_JORNADA apagado el boton de ayuda funciona a toda hora                     | F    | H    | Aprobado  |
| CP-037 | el acceso demo entra con usuario y contrasena solo si esta habilitado                        | F    | H    | Aprobado  |
| CP-038 | en produccion el acceso demo responde 404 aunque este activado                               | S    | N    | Aprobado  |
| CP-039 | el seeder de usuario1 crea la cuenta de prueba del colegio con historial                     | F    | H    | Aprobado  |
| CP-040 | el registro exige aceptar la version vigente de la politica de privacidad y deja constancia  | S    | N    | Aprobado  |

## Chat de apoyo IA — `AsistenteIaTest.php`

Nivel: Integración. Cubre: Conversación, límites, señales de riesgo, temas.

| ID     | Caso de prueba                                                                                              | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-041 | con consentimiento y dentro de la jornada la persona conversa y los mensajes quedan cifrados                | S    | H    | Aprobado  |
| CP-042 | el historial va a la IA sin datos personales y empezando por la persona                                     | S    | N    | Aprobado  |
| CP-043 | el contexto incluye el check-in de hoy                                                                      | F    | H    | Aprobado  |
| CP-044 | sin consentimiento, apagado, fuera de jornada o con caso rojo el chat no está disponible                    | S    | N    | Aprobado  |
| CP-045 | hay un máximo de mensajes por día                                                                           | F    | N    | Aprobado  |
| CP-046 | una señal de riesgo abre un caso rojo, responde con texto fijo y no llama a la IA                           | F    | N    | Aprobado  |
| CP-047 | una señal de riesgo escala un caso amarillo existente sin duplicarlo                                        | F    | N    | Aprobado  |
| CP-048 | si la IA falla no se guarda nada y la persona recibe un aviso                                               | F    | N    | Aprobado  |
| CP-049 | una respuesta que no es JSON se muestra igual como texto                                                    | F    | N    | Aprobado  |
| CP-050 | el mensaje es obligatorio y tiene un largo máximo                                                           | F    | N    | Aprobado  |
| CP-051 | solo se ofrece hablar con un profesional cuando la IA lo sugiere, no de entrada                             | F    | N    | Aprobado  |
| CP-052 | tras el check-in la IA abre la conversación con un saludo y no lo repite                                    | F    | N    | Aprobado  |
| CP-053 | sin check-in de hoy o con el chat bloqueado la IA no abre la conversación                                   | F    | N    | Aprobado  |
| CP-054 | si la IA falla al abrir, no se guarda nada y la persona puede escribir                                      | F    | N    | Aprobado  |
| CP-055 | pedir un profesional abre un caso amarillo con el motivo y no depende del permiso de IA                     | F    | N    | Aprobado  |
| CP-056 | pedir un profesional con un caso abierto le suma el motivo sin duplicar ni cambiar el nivel                 | F    | N    | Aprobado  |
| CP-057 | pedir un profesional fuera de la jornada no abre un caso                                                    | F    | N    | Aprobado  |
| CP-058 | el chat exige sesión                                                                                        | S    | N    | Aprobado  |
| CP-059 | la purga de una cuenta borra sus conversaciones con el asistente                                            | F    | H    | Aprobado  |
| CP-060 | los temas mencionados en el chat quedan en la línea de tiempo del caso abierto sin repetirse y sin el texto | F    | N    | Aprobado  |
| CP-061 | sin un caso abierto los temas no se anotan en ninguna parte                                                 | F    | N    | Aprobado  |
| CP-062 | el detector reconoce temas sin importar tildes ni mayúsculas                                                | F    | N    | Aprobado  |

## Autenticación OTP — `AutenticacionApiTest.php`

Nivel: Integración (API). Cubre: Solicitud y verificación de OTP, sesión y salida.

| ID     | Caso de prueba                                              | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------- | ---- | ---- | --------- |
| CP-063 | sin token la api rechaza con 401 en json                    | S    | N    | Aprobado  |
| CP-064 | un app user con token accede y solo ve datos no sensibles   | S    | N    | Aprobado  |
| CP-065 | el token se guarda hasheado y expira segun la configuracion | S    | H    | Aprobado  |
| CP-066 | la sesion web de un psicologo no abre la api movil          | F    | N    | Aprobado  |
| CP-067 | un token revocado deja de funcionar                         | S    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/AuthenticationTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                                                       | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-068 | login screen can be rendered                                         | F    | H    | Aprobado  |
| CP-069 | users can authenticate using the login screen                        | F    | H    | Aprobado  |
| CP-070 | users with two factor enabled are redirected to two factor challenge | F    | H    | Aprobado  |
| CP-071 | users can not authenticate with invalid password                     | S    | N    | Aprobado  |
| CP-072 | users can logout                                                     | F    | H    | Aprobado  |
| CP-073 | users are rate limited                                               | S    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/EmailVerificationTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                                                                            | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-074 | email verification screen can be rendered                                                 | F    | H    | Aprobado  |
| CP-075 | unverified users are redirected to the email verification prompt                          | F    | H    | Aprobado  |
| CP-076 | email can be verified                                                                     | F    | H    | Aprobado  |
| CP-077 | email is not verified with invalid hash                                                   | S    | N    | Aprobado  |
| CP-078 | email is not verified with invalid user id                                                | S    | N    | Aprobado  |
| CP-079 | verified user is redirected to dashboard from verification prompt                         | F    | H    | Aprobado  |
| CP-080 | already verified user visiting verification link is redirected without firing event again | F    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/PasswordConfirmationTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                                | Foco | Tipo | Resultado |
| ------ | --------------------------------------------- | ---- | ---- | --------- |
| CP-081 | confirm password screen can be rendered       | F    | H    | Aprobado  |
| CP-082 | password confirmation requires authentication | F    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/PasswordResetTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                              | Foco | Tipo | Resultado |
| ------ | ------------------------------------------- | ---- | ---- | --------- |
| CP-083 | reset password link screen can be rendered  | F    | H    | Aprobado  |
| CP-084 | reset password link can be requested        | F    | H    | Aprobado  |
| CP-085 | reset password screen can be rendered       | F    | H    | Aprobado  |
| CP-086 | password can be reset with valid token      | S    | H    | Aprobado  |
| CP-087 | password cannot be reset with invalid token | S    | N    | Aprobado  |

## Autenticación web (Fortify) — `Auth/RegistrationTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                      | Foco | Tipo | Resultado |
| ------ | ----------------------------------- | ---- | ---- | --------- |
| CP-088 | registration screen can be rendered | F    | H    | Aprobado  |
| CP-089 | new users can register              | F    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/TwoFactorChallengeTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                                                 | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------- | ---- | ---- | --------- |
| CP-090 | two factor challenge redirects to login when not authenticated | F    | H    | Aprobado  |
| CP-091 | two factor challenge can be rendered                           | F    | H    | Aprobado  |

## Autenticación web (Fortify) — `Auth/VerificationNotificationTest.php`

Nivel: Integración (web). Cubre: Login, registro, 2FA, verificación y reseteo de contraseña.

| ID     | Caso de prueba                                               | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------ | ---- | ---- | --------- |
| CP-092 | sends verification notification                              | F    | H    | Aprobado  |
| CP-093 | does not send verification notification if email is verified | F    | H    | Aprobado  |

## Autorización — `CasoPolicyTest.php`

Nivel: Integración. Cubre: Política de acceso a casos.

| ID     | Caso de prueba                                                                          | Foco | Tipo | Resultado |
| ------ | --------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-094 | un usuario sin ficha profesional no puede hacer nada con casos                          | F    | N    | Aprobado  |
| CP-095 | un profesional ve la bandeja y los casos sin asignar                                    | F    | N    | Aprobado  |
| CP-096 | un caso asignado lo ve solo su profesional                                              | F    | H    | Aprobado  |
| CP-097 | solo se puede tomar un caso nuevo y sin asignar                                         | F    | N    | Aprobado  |
| CP-098 | solo el profesional asignado gestiona un caso abierto                                   | S    | H    | Aprobado  |
| CP-099 | un caso cerrado ya no se puede gestionar                                                | F    | N    | Aprobado  |
| CP-100 | los casos no se crean ni se eliminan desde el panel                                     | F    | N    | Aprobado  |
| CP-101 | el seguimiento solo se inicia en casos en contacto o derivados del profesional asignado | F    | H    | Aprobado  |

## Tareas programadas — `ComandosProgramadosTest.php`

Nivel: Integración. Cubre: Omitidos, limpieza de OTP y tokens.

| ID     | Caso de prueba                                                                       | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-102 | registra omitido a quien no respondio, no a quien respondio ni a quien esta en pausa | F    | N    | Aprobado  |
| CP-103 | correrlo dos veces el mismo dia no duplica omitidos                                  | F    | N    | Aprobado  |
| CP-104 | varios omitidos seguidos abren un caso amarillo                                      | F    | H    | Aprobado  |
| CP-105 | un fallo con un usuario no frena a los demas y el comando lo informa                 | F    | N    | Aprobado  |
| CP-106 | limpia los codigos otp viejos y conserva los recientes                               | F    | H    | Aprobado  |
| CP-107 | las tareas quedan programadas a la hora esperada                                     | F    | H    | Aprobado  |
| CP-108 | los fines de semana no se registran omitidos ni abren casos                          | F    | N    | Aprobado  |
| CP-109 | respeta la jornada propia de cada persona                                            | F    | H    | Aprobado  |

## Dashboard — `DashboardTest.php`

Nivel: Integración (web). Cubre: Acceso al dashboard.

| ID     | Caso de prueba                              | Foco | Tipo | Resultado |
| ------ | ------------------------------------------- | ---- | ---- | --------- |
| CP-110 | guests are redirected to the login page     | F    | H    | Aprobado  |
| CP-111 | authenticated users can visit the dashboard | F    | H    | Aprobado  |

## Privacidad y derechos — `EliminacionCuentaTest.php`

Nivel: Integración. Cubre: Eliminación lógica de cuenta.

| ID     | Caso de prueba                                                                                   | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-112 | con el codigo correcto la cuenta queda oculta pero sus filas se conservan                        | F    | H    | Aprobado  |
| CP-113 | se revocan los consentimientos y se anulan las invitaciones, conservando el historial            | S    | H    | Aprobado  |
| CP-114 | un codigo incorrecto o sin pedirlo no elimina nada                                               | F    | N    | Aprobado  |
| CP-115 | exige sesion y borra los codigos pendientes del telefono                                         | S    | N    | Aprobado  |
| CP-116 | el token de una cuenta eliminada deja de funcionar                                               | S    | H    | Aprobado  |
| CP-117 | no se puede iniciar sesion con el telefono de una cuenta eliminada, pero si registrarse de nuevo | F    | N    | Aprobado  |
| CP-118 | no se avisa a contactos ni se consulta identidad de una cuenta eliminada                         | S    | N    | Aprobado  |
| CP-119 | el panel sigue mostrando el caso, con el alias y la marca de cuenta eliminada                    | F    | H    | Aprobado  |
| CP-120 | los comandos programados ignoran las cuentas eliminadas                                          | F    | H    | Aprobado  |

## Humo — `ExampleTest.php`

Nivel: Integración (web). Cubre: Ruta de inicio.

| ID     | Caso de prueba                | Foco | Tipo | Resultado |
| ------ | ----------------------------- | ---- | ---- | --------- |
| CP-121 | returns a successful response | F    | H    | Aprobado  |

## Jornada laboral — `JornadaLaboralTest.php`

Nivel: Integración. Cubre: Alcance horario del seguimiento.

| ID     | Caso de prueba                                                                    | Foco | Tipo | Resultado |
| ------ | --------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-122 | esta en horario solo en dias laborales y entre inicio (incluido) y fin (excluido) | F    | H    | Aprobado  |
| CP-123 | los minutos laborales dejan fuera noches y fines de semana                        | F    | N    | Aprobado  |
| CP-124 | la jornada se lee de la persona con valores por defecto y su duracion             | F    | H    | Aprobado  |
| CP-125 | valida la duracion minima y la hora del check-in                                  | F    | H    | Aprobado  |

## Autenticación OTP — `LoginOtpTest.php`

Nivel: Integración (API). Cubre: Reglas de seguridad del OTP (límites, intentos, hash).

| ID     | Caso de prueba                                                          | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-126 | un telefono registrado recibe un codigo y en la base solo quedan hashes | S    | N    | Aprobado  |
| CP-127 | un telefono desconocido recibe la misma respuesta pero no se envia nada | F    | N    | Aprobado  |
| CP-128 | el codigo correcto entrega un token que abre la api                     | S    | H    | Aprobado  |
| CP-129 | un codigo no se puede usar dos veces                                    | F    | N    | Aprobado  |
| CP-130 | todos los fallos dan el mismo mensaje                                   | F    | H    | Aprobado  |
| CP-131 | tras los intentos maximos ni el codigo correcto sirve                   | S    | N    | Aprobado  |
| CP-132 | un codigo vencido se rechaza                                            | S    | N    | Aprobado  |
| CP-133 | pedir otro codigo invalida el anterior                                  | S    | N    | Aprobado  |
| CP-134 | el dispositivo se registra hasheado y solo el primero es nuevo          | S    | H    | Aprobado  |
| CP-135 | se limitan las solicitudes por telefono                                 | F    | H    | Aprobado  |
| CP-136 | se valida el formato del telefono y del codigo                          | F    | N    | Aprobado  |
| CP-137 | cerrar sesion revoca solo el token usado                                | S    | H    | Aprobado  |
| CP-138 | fuera de local el driver de log no escribe telefonos ni codigos         | F    | N    | Aprobado  |

## Modelo de datos — `ModelosBackendTest.php`

Nivel: Integración (modelo). Cubre: Modelos, relaciones, cifrado y separación de identidad.

| ID     | Caso de prueba                                                      | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-139 | el app user genera su codigo_interno uuid automaticamente           | F    | N    | Aprobado  |
| CP-140 | los datos de identidad se guardan cifrados y no salen al serializar | S    | N    | Aprobado  |
| CP-141 | AppUser no tiene relacion Eloquent con Identidad                    | S    | N    | Aprobado  |
| CP-142 | el contenido de las notas clinicas se cifra y esta oculto           | F    | H    | Aprobado  |
| CP-143 | las relaciones de un caso responden                                 | F    | H    | Aprobado  |
| CP-144 | el scope abiertos excluye los casos cerrados                        | F    | H    | Aprobado  |
| CP-145 | el scope activos de consentimientos excluye los revocados           | F    | H    | Aprobado  |
| CP-146 | un app user se relaciona con check-ins y contactos con pivot        | F    | H    | Aprobado  |

## Autenticación OTP — `ModelosOtpTest.php`

Nivel: Integración (modelo). Cubre: Modelos OtpCodigo, Dispositivo y hash de teléfono.

| ID     | Caso de prueba                                                      | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-147 | la identidad calcula su telefono_hash al guardarse                  | S    | H    | Aprobado  |
| CP-148 | el hash ignora espacios y guiones del telefono                      | S    | H    | Aprobado  |
| CP-149 | se encuentra una identidad por telefono aunque este cifrado         | S    | N    | Aprobado  |
| CP-150 | al cambiar el telefono se recalcula el hash                         | S    | N    | Aprobado  |
| CP-151 | el telefono_hash no sale al serializar la identidad                 | S    | N    | Aprobado  |
| CP-152 | sin pepper configurado el hash falla en vez de usar una clave vacia | S    | N    | Aprobado  |
| CP-153 | el scope vigentes excluye codigos vencidos y consumidos             | S    | N    | Aprobado  |
| CP-154 | el codigo otp guarda hashes y no sale al serializar                 | S    | N    | Aprobado  |
| CP-155 | un app user tiene dispositivos y un dispositivo no se repite        | F    | N    | Aprobado  |

## Orientación IA (fase 1) — `OrientacionIaTest.php`

Nivel: Integración. Cubre: Generación, anonimización, reglas de nivel.

| ID     | Caso de prueba                                                                                    | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-156 | con consentimiento y una señal, abre un caso amarillo y deja la orientación pendiente de revisión | F    | H    | Aprobado  |
| CP-157 | el resumen y las señales se guardan cifrados                                                      | S    | H    | Aprobado  |
| CP-158 | sin consentimiento no se llama a la IA                                                            | S    | N    | Aprobado  |
| CP-159 | con el consentimiento revocado tampoco se llama a la IA                                           | F    | H    | Aprobado  |
| CP-160 | con un caso rojo abierto no se usa IA                                                             | F    | N    | Aprobado  |
| CP-161 | un "bien" sin nota y un omitido no llaman a la IA                                                 | F    | N    | Aprobado  |
| CP-162 | un "bien" con nota sí se analiza                                                                  | F    | H    | Aprobado  |
| CP-163 | la IA nunca baja el nivel: con un caso amarillo y una sugerencia verde, sigue amarillo            | F    | N    | Aprobado  |
| CP-164 | verde sin caso no abre nada ni guarda nada                                                        | F    | N    | Aprobado  |
| CP-165 | si la IA sugiere rojo solo se abre amarillo: subir a rojo lo decide un profesional                | F    | H    | Aprobado  |
| CP-166 | con un caso amarillo y una sugerencia roja no se escala solo                                      | F    | N    | Aprobado  |
| CP-167 | si el proveedor falla no se lanza excepción y no queda nada guardado                              | F    | N    | Aprobado  |
| CP-168 | una respuesta con formato inválido se descarta with data set "dataset "no es JSON""               | F    | N    | Aprobado  |
| CP-169 | una respuesta con formato inválido se descarta with data set "dataset "nivel inventado""          | S    | N    | Aprobado  |
| CP-170 | una respuesta con formato inválido se descarta with data set "dataset "sin resumen""              | F    | N    | Aprobado  |
| CP-171 | acepta el JSON aunque venga dentro de un bloque de código                                         | F    | N    | Aprobado  |
| CP-172 | lo que se envía a la IA no incluye identidad y se quitan datos personales de la nota              | S    | N    | Aprobado  |
| CP-173 | también envía los check-ins previos como contexto                                                 | F    | H    | Aprobado  |
| CP-174 | con el asistente apagado no se llama a la IA                                                      | F    | N    | Aprobado  |
| CP-175 | registrar un check-in encola la orientación solo si el asistente está encendido                   | F    | H    | Aprobado  |
| CP-176 | de punta a punta: el check-in queda guardado aunque la IA falle                                   | F    | H    | Aprobado  |
| CP-177 | de punta a punta: el check-in genera la orientación                                               | F    | H    | Aprobado  |
| CP-178 | Bedrock: llama a la API Converse con la clave y devuelve el texto del modelo                      | F    | H    | Aprobado  |
| CP-179 | Bedrock: un error de la API lanza excepción                                                       | F    | H    | Aprobado  |
| CP-180 | el driver bedrock exige modelo y clave                                                            | S    | N    | Aprobado  |
| CP-181 | el driver simulado no se puede usar en producción                                                 | F    | N    | Aprobado  |

## Panel de casos — `Panel/CasoAccionesTest.php`

Nivel: Integración (web). Cubre: Tomar, devolver, reclasificar, derivar, cerrar, seguimiento.

| ID     | Caso de prueba                                                           | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-182 | tomar un caso nuevo lo asigna y deja un evento                           | F    | H    | Aprobado  |
| CP-183 | no se puede tomar un caso ya asignado a otro                             | F    | N    | Aprobado  |
| CP-184 | sin cupo el servicio rechaza y el error llega como accion                | F    | N    | Aprobado  |
| CP-185 | un usuario sin ficha profesional no puede tomar casos                    | F    | N    | Aprobado  |
| CP-186 | devolver deja el caso nuevo y sin asignar                                | F    | N    | Aprobado  |
| CP-187 | otro profesional no puede devolver ni cerrar un caso ajeno               | S    | N    | Aprobado  |
| CP-188 | reclasificar cambia el nivel y deja un evento                            | F    | H    | Aprobado  |
| CP-189 | reclasificar rechaza un nivel inexistente                                | F    | N    | Aprobado  |
| CP-190 | derivar a un destino sugerido cambia el estado y registra el destino     | F    | N    | Aprobado  |
| CP-191 | no se puede derivar a un destino que no corresponde a la comuna del caso | F    | N    | Aprobado  |
| CP-192 | cerrar marca el caso como cerrado y ya no se puede gestionar             | F    | N    | Aprobado  |
| CP-193 | el profesional asignado guarda notas cifradas                            | S    | H    | Aprobado  |
| CP-194 | las notas exigen contenido y solo las escribe el profesional asignado    | S    | N    | Aprobado  |
| CP-195 | el detalle envia los destinos solo a quien puede gestionar el caso       | F    | H    | Aprobado  |
| CP-196 | iniciar seguimiento desde el panel cambia el estado y deja un evento     | F    | H    | Aprobado  |
| CP-197 | el seguimiento lo inicia solo el profesional asignado y no se repite     | S    | N    | Aprobado  |
| CP-198 | el detalle indica si se puede iniciar el seguimiento                     | F    | H    | Aprobado  |

## Panel de casos — `Panel/CasoIdentidadTest.php`

Nivel: Integración (web). Cubre: Protocolo de emergencia.

| ID     | Caso de prueba                                                                 | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-199 | el profesional asignado obtiene la identidad y queda registrada la consulta    | S    | H    | Aprobado  |
| CP-200 | sin consentimiento se rechaza y no queda ningun evento                         | S    | N    | Aprobado  |
| CP-201 | el motivo es obligatorio y debe ser descriptivo                                | F    | H    | Aprobado  |
| CP-202 | no se consulta la identidad en casos amarillos                                 | S    | N    | Aprobado  |
| CP-203 | no se consulta la identidad en casos ajenos ni cerrados                        | S    | N    | Aprobado  |
| CP-204 | un usuario sin ficha profesional no puede consultar la identidad               | S    | N    | Aprobado  |
| CP-205 | el detalle informa si el protocolo esta disponible sin enviar datos personales | F    | N    | Aprobado  |

## Panel de casos — `Panel/CasoPanelTest.php`

Nivel: Integración (web). Cubre: Bandeja, filtros y detalle.

| ID     | Caso de prueba                                                            | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-206 | la bandeja exige iniciar sesion                                           | S    | N    | Aprobado  |
| CP-207 | un usuario sin ficha profesional no abre la bandeja                       | F    | N    | Aprobado  |
| CP-208 | el profesional ve los casos sin asignar y los suyos, pero no los de otros | F    | N    | Aprobado  |
| CP-209 | los casos cerrados solo aparecen al filtrar por cerrado                   | F    | H    | Aprobado  |
| CP-210 | los filtros por nivel y asignacion funcionan                              | F    | H    | Aprobado  |
| CP-211 | un filtro invalido se rechaza                                             | S    | N    | Aprobado  |
| CP-212 | la bandeja pone primero los casos rojos                                   | F    | H    | Aprobado  |
| CP-213 | el panel nunca expone datos personales del usuario de la app              | F    | N    | Aprobado  |
| CP-214 | el detalle muestra la linea de tiempo del caso                            | F    | H    | Aprobado  |
| CP-215 | el detalle de un caso asignado a otro profesional es 403                  | S    | N    | Aprobado  |
| CP-216 | las notas clinicas solo las recibe el profesional asignado                | F    | H    | Aprobado  |

## Panel de casos — `Panel/CasoSupervisorTest.php`

Nivel: Integración (web). Cubre: Reabrir y reasignar (supervisor).

| ID     | Caso de prueba                                                                                            | Foco | Tipo | Resultado |
| ------ | --------------------------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-217 | un supervisor reabre un caso cerrado y vuelve a la bandeja sin asignar                                    | S    | N    | Aprobado  |
| CP-218 | no se reabre si la persona ya tiene otro caso abierto, si el caso no esta cerrado ni si eliminó su cuenta | F    | N    | Aprobado  |
| CP-219 | un profesional comun no puede reabrir ni reasignar                                                        | F    | N    | Aprobado  |
| CP-220 | un supervisor reasigna un caso en curso y queda el historial                                              | S    | H    | Aprobado  |
| CP-221 | reasignar un caso nuevo sin asignar lo deja en contacto                                                   | F    | N    | Aprobado  |
| CP-222 | no se reasigna a alguien sin cupo, al mismo profesional, a un usuario sin ficha ni un caso cerrado        | F    | N    | Aprobado  |
| CP-223 | los supervisores ven todos los casos pero no las notas clinicas ajenas                                    | S    | N    | Aprobado  |
| CP-224 | los candidatos excluyen al asignado y muestran la carga                                                   | F    | H    | Aprobado  |

## Dashboard — `Panel/DashboardPanelTest.php`

Nivel: Integración (web). Cubre: Resumen del profesional.

| ID     | Caso de prueba                                                                                     | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-225 | quien no tiene ficha profesional ve el dashboard sin cifras                                        | F    | N    | Aprobado  |
| CP-226 | el resumen cuenta los casos sin asignar y los propios, sin contar cerrados ni ajenos               | S    | N    | Aprobado  |
| CP-227 | por atender pone primero los rojos y no expone datos personales                                    | S    | N    | Aprobado  |
| CP-228 | sin cupo el resumen lo indica                                                                      | F    | N    | Aprobado  |
| CP-229 | la guardia muestra quién está de turno y si soy yo                                                 | F    | N    | Aprobado  |
| CP-230 | un invitado sigue siendo redirigido al login                                                       | F    | H    | Aprobado  |
| CP-231 | un rojo sin tomar es critico antes que un amarillo, segun los umbrales                             | F    | N    | Aprobado  |
| CP-232 | los casos propios sin actividad reciente piden accion, y una nota o un evento los saca de la lista | F    | N    | Aprobado  |
| CP-233 | el caso mas abandonado aparece primero entre los que piden accion                                  | F    | H    | Aprobado  |
| CP-234 | la espera cuenta solo minutos de la jornada: una noche no vuelve critico un caso                   | F    | N    | Aprobado  |
| CP-235 | los dias sin actividad se miden en jornadas: un fin de semana no cuenta                            | F    | N    | Aprobado  |

## Dashboard — `Panel/EstadisticasPanelTest.php`

Nivel: Integración (web). Cubre: Carga del equipo y estadísticas.

| ID     | Caso de prueba                                                                       | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-236 | solo los supervisores reciben el equipo y las estadisticas                           | S    | H    | Aprobado  |
| CP-237 | el equipo muestra la carga de cada profesional y quien esta de guardia               | F    | H    | Aprobado  |
| CP-238 | cuenta casos nuevos y cerrados dentro de la ventana y por semana                     | F    | H    | Aprobado  |
| CP-239 | el primer contacto promedia solo hasta la primera vez que se toma el caso, por nivel | F    | H    | Aprobado  |
| CP-240 | las derivaciones se agrupan por destino de mas a menos                               | F    | N    | Aprobado  |

## Panel de casos — `Panel/LlamadaCasoTest.php`

Nivel: Integración (web). Cubre: Registro de llamadas en casos rojos.

| ID     | Caso de prueba                                                                     | Foco | Tipo | Resultado |
| ------ | ---------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-241 | el profesional asignado registra una llamada y queda constancia de a quien y quien | F    | H    | Aprobado  |
| CP-242 | el texto de la llamada se guarda cifrado                                           | S    | H    | Aprobado  |
| CP-243 | solo en casos rojos abiertos y solo el profesional asignado                        | S    | H    | Aprobado  |
| CP-244 | se exige destinatario valido y una descripcion                                     | S    | N    | Aprobado  |
| CP-245 | el detalle entrega las llamadas y los numeros solo al profesional asignado         | F    | H    | Aprobado  |

## Orientación IA (fase 1) — `Panel/OrientacionIaPanelTest.php`

Nivel: Integración (web). Cubre: Confirmar o descartar orientaciones.

| ID     | Caso de prueba                                                                 | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-246 | el profesional asignado ve las orientaciones del caso                          | F    | H    | Aprobado  |
| CP-247 | avisa cuando la IA sugiere un nivel más grave que el del caso                  | F    | H    | Aprobado  |
| CP-248 | quien no es el asignado no recibe las orientaciones, ni siquiera un supervisor | S    | N    | Aprobado  |
| CP-249 | el asignado confirma la orientación y queda quién la revisó                    | F    | H    | Aprobado  |
| CP-250 | el asignado puede descartarla                                                  | F    | H    | Aprobado  |
| CP-251 | una orientación ya revisada no se puede cambiar                                | F    | N    | Aprobado  |
| CP-252 | la decisión debe ser confirmar o descartar                                     | F    | H    | Aprobado  |
| CP-253 | quien no es el profesional asignado no puede revisar                           | F    | N    | Aprobado  |
| CP-254 | un usuario sin ficha profesional no puede revisar                              | F    | N    | Aprobado  |

## Guardia y turnos — `Panel/TurnoPanelTest.php`

Nivel: Integración (web). Cubre: Lectura y gestión de turnos.

| ID     | Caso de prueba                                                                | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-255 | un usuario sin ficha profesional no ve los turnos                             | F    | N    | Aprobado  |
| CP-256 | un invitado es redirigido al login                                            | F    | H    | Aprobado  |
| CP-257 | lista el turno vigente y los proximos, sin los terminados                     | F    | N    | Aprobado  |
| CP-258 | un supervisor crea un turno con sus profesionales                             | S    | N    | Aprobado  |
| CP-259 | un profesional sin permiso de supervisor no puede planificar turnos           | S    | N    | Aprobado  |
| CP-260 | el turno exige titular, fin posterior al inicio y profesionales sin repetir   | S    | N    | Aprobado  |
| CP-261 | un supervisor edita un turno y reemplaza a sus profesionales                  | S    | N    | Aprobado  |
| CP-262 | un turno terminado no se edita ni se borra                                    | F    | N    | Aprobado  |
| CP-263 | un supervisor borra un turno futuro y la pagina informa quien puede gestionar | S    | N    | Aprobado  |

## Privacidad y derechos — `PurgaDatosTest.php`

Nivel: Integración. Cubre: Purga definitiva y auditoría.

| ID     | Caso de prueba                                                                         | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-264 | sin --ejecutar solo simula y no borra nada                                             | F    | N    | Aprobado  |
| CP-265 | ejecutar borra la identidad, los contactos y los dispositivos pero conserva lo clinico | S    | H    | Aprobado  |
| CP-266 | la purga queda auditada sin datos de personas                                          | F    | N    | Aprobado  |
| CP-267 | ejecutar exige un operador y pide confirmacion                                         | S    | N    | Aprobado  |
| CP-268 | --antes-de purga solo las cuentas eliminadas antes de esa fecha                        | F    | H    | Aprobado  |
| CP-269 | --cuenta purga solo esa cuenta                                                         | F    | H    | Aprobado  |
| CP-270 | las cuentas activas nunca se tocan y repetir la purga no hace nada                     | F    | N    | Aprobado  |
| CP-271 | una fecha invalida se rechaza                                                          | S    | N    | Aprobado  |
| CP-272 | la purga no esta programada: la decide un administrador                                | F    | N    | Aprobado  |

## Servicios de casos — `Services/CasoServiceTest.php`

Nivel: Integración (servicio). Cubre: Transiciones de estado y eventos.

| ID     | Caso de prueba                                                              | Foco | Tipo | Resultado |
| ------ | --------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-273 | abrir crea el caso nuevo con sus motivos y el evento creado                 | F    | H    | Aprobado  |
| CP-274 | tomar asigna el caso, cambia el estado y registra el evento                 | F    | H    | Aprobado  |
| CP-275 | tomar rechaza un caso que ya fue tomado                                     | F    | N    | Aprobado  |
| CP-276 | tomar rechaza a un usuario sin ficha profesional                            | F    | N    | Aprobado  |
| CP-277 | tomar rechaza cuando el profesional alcanzó su límite de casos              | S    | N    | Aprobado  |
| CP-278 | devolver libera el caso y lo deja nuevo                                     | F    | H    | Aprobado  |
| CP-279 | devolver rechaza a un profesional que no tiene el caso                      | F    | N    | Aprobado  |
| CP-280 | reclasificar cambia el nivel y deja el detalle en el evento                 | F    | H    | Aprobado  |
| CP-281 | reclasificar al mismo nivel no crea evento                                  | F    | N    | Aprobado  |
| CP-282 | derivar marca el caso como derivado y guarda el destino en el evento        | F    | N    | Aprobado  |
| CP-283 | cerrar fija cerrado_at y después no se puede reclasificar                   | F    | N    | Aprobado  |
| CP-284 | iniciar seguimiento desde en contacto cambia el estado y registra el evento | F    | H    | Aprobado  |
| CP-285 | un caso derivado tambien puede pasar a seguimiento                          | F    | H    | Aprobado  |
| CP-286 | no se inicia seguimiento si el caso ya esta en seguimiento                  | F    | N    | Aprobado  |
| CP-287 | no se inicia seguimiento en un caso de otro profesional ni cerrado          | F    | N    | Aprobado  |

## Servicios de casos — `Services/GuardiaYDerivacionTest.php`

Nivel: Integración (servicio). Cubre: Guardia, cupo y derivaciones.

| ID     | Caso de prueba                                                                      | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-288 | enGuardia devuelve solo a quienes tienen un turno vigente con ese rol               | F    | N    | Aprobado  |
| CP-289 | tieneCupo compara los casos abiertos con el límite                                  | S    | H    | Aprobado  |
| CP-290 | destinosSugeridos incluye los nacionales y los de la comuna, y excluye los de otras | F    | H    | Aprobado  |

## Privacidad y derechos — `Services/PrivacidadServiceTest.php`

Nivel: Integración (servicio). Cubre: Consentimientos y consulta de identidad.

| ID     | Caso de prueba                                                                     | Foco | Tipo | Resultado |
| ------ | ---------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-291 | registrar crea el perfil y la identidad unidos por codigo_interno                  | S    | H    | Aprobado  |
| CP-292 | otorgar un consentimiento es idempotente y revocar lo deja inactivo                | F    | H    | Aprobado  |
| CP-293 | la identidad de emergencia se entrega solo con caso rojo asignado y consentimiento | S    | H    | Aprobado  |
| CP-294 | la identidad de emergencia se niega en casos amarillos                             | S    | H    | Aprobado  |

## Triaje — `Services/TriajeServiceTest.php`

Nivel: Integración (servicio). Cubre: Reglas de triaje por tendencia.

| ID     | Caso de prueba                                                           | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-295 | tres check-ins negativos en días seguidos abren un caso amarillo         | F    | H    | Aprobado  |
| CP-296 | dos check-ins negativos no abren caso                                    | F    | N    | Aprobado  |
| CP-297 | cinco mal emocional seguidos abren un caso rojo                          | F    | H    | Aprobado  |
| CP-298 | tres omitidos seguidos abren un caso amarillo por check-ins omitidos     | F    | H    | Aprobado  |
| CP-299 | no duplica el caso abierto y el botón de ayuda escala un amarillo a rojo | F    | N    | Aprobado  |
| CP-300 | los check-ins anteriores al último cierre no reabren el caso             | F    | N    | Aprobado  |
| CP-301 | registrar un check-in dispara el triaje                                  | F    | H    | Aprobado  |
| CP-302 | no se puede registrar dos check-ins el mismo día                         | F    | N    | Aprobado  |
| CP-303 | responder reemplaza el check-in omitido del día                          | F    | H    | Aprobado  |
| CP-304 | registrarOmitido no hace nada si el usuario pausó la app                 | F    | N    | Aprobado  |

## Configuración de cuenta — `Settings/ProfileUpdateTest.php`

Nivel: Integración (web). Cubre: Perfil y seguridad del profesional.

| ID     | Caso de prueba                                                             | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-305 | profile page is displayed                                                  | F    | H    | Aprobado  |
| CP-306 | profile information can be updated                                         | F    | H    | Aprobado  |
| CP-307 | email verification status is unchanged when the email address is unchanged | F    | H    | Aprobado  |
| CP-308 | user can delete their account                                              | F    | H    | Aprobado  |
| CP-309 | correct password must be provided to delete account                        | F    | H    | Aprobado  |

## Configuración de cuenta — `Settings/SecurityTest.php`

Nivel: Integración (web). Cubre: Perfil y seguridad del profesional.

| ID     | Caso de prueba                                                    | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------- | ---- | ---- | --------- |
| CP-310 | security page is displayed                                        | F    | H    | Aprobado  |
| CP-311 | security page requires password confirmation when enabled         | F    | H    | Aprobado  |
| CP-312 | security page renders without two factor when feature is disabled | F    | H    | Aprobado  |
| CP-313 | password can be updated                                           | F    | H    | Aprobado  |
| CP-314 | correct password must be provided to update password              | F    | H    | Aprobado  |

## Humo — `Unit/ExampleTest.php`

Nivel: Unitaria. Cubre: Prueba de ejemplo.

| ID     | Caso de prueba    | Foco | Tipo | Resultado |
| ------ | ----------------- | ---- | ---- | --------- |
| CP-315 | that true is true | F    | H    | Aprobado  |

## API móvil (registro con datos obligatorios) — `Api/ApiMovilTest.php`

Nivel: Integración (API). Cubre: Nombre, RUT y teléfono obligatorios; validación del dígito verificador.

| ID     | Caso de prueba                                                                         | Foco | Tipo | Resultado |
| ------ | -------------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-332 | nombre, RUT y telefono son obligatorios al registrarse                                 | S    | N    | Aprobado  |
| CP-333 | un RUT con digito verificador incorrecto se rechaza y uno valido se guarda normalizado | S    | N    | Aprobado  |
| CP-339 | un estado que no es bien exige elegir el motivo y lo guarda                            | S    | N    | Aprobado  |
| CP-342 | el estado cansado se retiro: la API lo rechaza y el catalogo no lo ofrece              | F    | N    | Aprobado  |
| CP-344 | con el motivo otro la explicacion es obligatoria y con los demas es opcional           | S    | N    | Aprobado  |
| CP-340 | el estado bien no lleva motivo y el catalogo publica las cuatro opciones               | F    | N    | Aprobado  |

## Registro del panel — `Panel/RegistroPanelTest.php`

Nivel: Integración (web). Cubre: Módulo Registro y registro semanal en el detalle del caso.

| ID     | Caso de prueba                                                                             | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-334 | exige sesion y ficha profesional                                                           | S    | N    | Aprobado  |
| CP-335 | solo aparecen las personas que dieron el permiso de compartir                              | S    | N    | Aprobado  |
| CP-336 | ordena por color, arma la semana y no expone notas ni identidad                            | S    | H    | Aprobado  |
| CP-337 | la semana ignora registros de hace mas de siete dias                                       | F    | N    | Aprobado  |
| CP-338 | el detalle del caso incluye la semana y la nota solo la ve el profesional asignado         | S    | N    | Aprobado  |
| CP-341 | muestra el motivo de cada registro, el total por motivo y el motivo en el detalle del caso | S    | H    | Aprobado  |

## Triaje con el estado «mal» — `Services/TriajeServiceTest.php`

Nivel: Integración (servicio). Cubre: Reglas de tendencia con el estado nuevo.

| ID     | Caso de prueba                                                     | Foco | Tipo | Resultado |
| ------ | ------------------------------------------------------------------ | ---- | ---- | --------- |
| CP-343 | tres mal seguidos abren un caso amarillo y cinco seguidos uno rojo | S    | H    | Aprobado  |

## Periodo del piloto, reconocimiento y ayuda — `PeriodoPilotoTest.php`, `ReconocimientoTest.php`, `AyudaDisponibilidadTest.php`

Nivel: Integración. Cubre: Periodo de métricas configurable, felicitación por racha, disponibilidad y habilitación manual del botón de ayuda, identidad en casos amarillos.

| ID     | Caso de prueba                                                                      | Foco | Tipo | Resultado |
| ------ | ----------------------------------------------------------------------------------- | ---- | ---- | --------- |
| CP-345 | el periodo del piloto parte de la fecha configurada y dura al menos siete dias      | F    | H    | Aprobado  |
| CP-346 | la racha de dias seguidos bien dispara el mensaje de reconocimiento                 | F    | H    | Aprobado  |
| CP-347 | la identidad se consulta en casos amarillos y con la opcion apagada se niega        | S    | H    | Aprobado  |
| CP-348 | fuera de la jornada la ayuda se habilita con un caso abierto o por el profesional   | F    | H    | Aprobado  |
| CP-349 | solo el profesional asignado habilita la ayuda y solo con las horas permitidas      | S    | N    | Aprobado  |
| CP-350 | el submotivo debe pertenecer al motivo elegido y se guarda en el check-in           | S    | N    | Aprobado  |
| CP-351 | el comando crea la organizacion con un codigo de invitacion                         | F    | H    | Aprobado  |
| CP-352 | verificar un codigo devuelve la organizacion y uno invalido o inactivo da 404       | S    | N    | Aprobado  |
| CP-353 | el registro guarda la organizacion por codigo y el cargo de su tipo                 | F    | H    | Aprobado  |
| CP-354 | el registro rechaza un codigo inexistente y un cargo de otro tipo de organizacion   | S    | N    | Aprobado  |
| CP-355 | tres días mal dentro de la semana abren un caso amarillo aunque no sean seguidos    | F    | H    | Aprobado  |
| CP-356 | los días mal fuera de la ventana no cuentan y el umbral es configurable             | F    | N    | Aprobado  |
| CP-357 | dos respuestas el mismo día cuentan como un solo día mal                            | F    | N    | Aprobado  |
| CP-358 | el registro y el caso muestran el motivo específico elegido en la app               | F    | H    | Aprobado  |
| CP-359 | marca la emergencia del botón de ayuda y la nota solo la ve el profesional asignado | F    | H    | Aprobado  |
| CP-360 | los días mal seguidos se pueden definir aparte de la regla de la ventana            | F    | H    | Aprobado  |
