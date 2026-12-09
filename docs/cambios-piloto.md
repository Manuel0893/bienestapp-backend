# Cambios para el piloto (especificación técnica)

Fecha: 2 de diciembre de 2026. Fuente: `docs/plan-evaluacion-piloto.md`.

Este documento dice **qué construir ahora y qué no**. El objetivo del trabajo hasta marzo de 2027 es que
el piloto se pueda medir, no sumar funciones. Respeta todas las reglas de `CLAUDE.md` (tablas en español,
`protected $table`, enums en `app/Enums`, lógica en `app/Services`, solo datos ficticios en pruebas).

## Prioridad y congelamiento

**Construir ahora** (bloquean la Puerta 1 del piloto), en este orden:

1. C1 Pregunta de primera consulta
2. C2 Seguimiento de derivaciones
3. C3 Modo línea base
4. C4 Cuestionario de inicio y cierre (genérico; el instrumento lo define el equipo psicológico)
5. C5 Comando de métricas del piloto
6. C6 Producción mínima (fuera del código de la app; ver al final)

**Congelado hasta después del piloto** (no implementar aunque esté en la hoja de ruta): mensajería con el
profesional, rutinas guiadas para verde, nuevas fases de IA, refresh token, gestión de profesionales desde
el panel, push desde el servidor (las notificaciones locales bastan para el piloto).

Cada cambio de esquema es una **excepción documentada** a "no crear migraciones nuevas": agrégala a la lista
de excepciones de `docs/plan-modelos.md` y `docs/arquitectura-comun.md`.

---

## C1 – Pregunta de primera consulta (métrica E1)

**Qué:** en el registro desde la app, la pregunta opcional "¿Has consultado alguna vez a un profesional de
salud mental?".

- Migración: columna `consulto_antes` en `app_users`, nullable.
- Enum `App\Enums\ConsultaPrevia`: `si`, `no`, `prefiero_no_decir`. `null` = no respondió.
- API: campo opcional en el registro (`/api/v1`) y editable en el perfil. Validación con el enum.
- Nunca se envía a la IA ni aparece en la bandeja; el profesional puede verlo en la ficha del caso.

**Aceptación:** registro funciona con y sin el campo; test de validación; el valor no aparece en respuestas
de la IA ni en logs.

## C2 – Seguimiento de derivaciones (métrica E4)

**Qué:** tras derivar un caso, el profesional registra si la persona llegó al destino.

- Agregar `derivacion_seguimiento` a `TipoEventoCaso` (ampliación del enum `caso_eventos.tipo`).
- Enum `App\Enums\ResultadoDerivacion`: `llego`, `no_llego`, `no_se_sabe`; guardar en `caso_eventos.detalle`
  o en una columna nueva (decide la opción más simple y coherente con el código actual, y explícalo).
- Panel: en un caso con evento `derivado`, mostrar desde los 7 días un aviso "Registrar resultado de la
  derivación" con las tres opciones. Acción en `CasoAccionController`, lógica en `CasoService`
  (misma transacción y reglas que el resto de eventos).
- Solo el profesional asignado o un supervisor puede registrarlo (`CasoPolicy`).

**Aceptación:** evento visible en la línea de tiempo; tests de política y de servicio.

## C3 – Modo línea base (semanas 1 y 2)

**Qué:** periodo en que el triaje solo aplica reglas fijas de riesgo, no las de tendencia.

- Configuración en `config/triaje.php` (o el archivo de configuración que ya use `TriajeService`):
  `linea_base_hasta` (fecha, desde `.env`, `TRIAJE_LINEA_BASE_HASTA`) **o** días desde el registro de cada
  persona (`TRIAJE_LINEA_BASE_DIAS=14`). Preferir días desde el registro: sirve también para quien se
  inscribe tarde.
- Durante la línea base: el botón de ayuda, las señales rojas del chat y cualquier regla de riesgo siguen
  activas. Solo se omiten las reglas de tendencia (p. ej. N días "cansado").
- Las orientaciones de IA no suben a amarillo durante la línea base.

**Aceptación:** tests que demuestren que un rojo abre caso en línea base y que una tendencia no lo abre;
que pasado el periodo sí lo abre.

## C4 – Cuestionario de inicio y cierre (métrica E3, RF1.7)

**Qué:** cuestionario breve y voluntario, una vez al inicio y otra al cierre del piloto.

- Diseño genérico porque el instrumento no está decidido (pendiente con el equipo psicológico):
    - `cuestionarios` (código, nombre, versión, preguntas en JSON con opciones y puntaje, reglas de alerta).
    - `respuestas_cuestionario` (app_user_id, cuestionario_id, momento: `inicio`/`cierre`, respuestas en JSON
      cifrado, puntaje total, respondido_at).
- No cargar ningún instrumento con texto real todavía: seeder con un cuestionario **ficticio** de ejemplo.
- Si un puntaje supera el umbral de alerta definido en el cuestionario, abrir caso amarillo con motivo
  "Cuestionario" (ya existe en `motivos`). La lógica va en un servicio nuevo (`CuestionarioService`) que
  reutiliza `TriajeService`/`CasoService`.
- App: pantalla para responder cuando haya un cuestionario pendiente; se puede omitir.
- Respuestas visibles solo para la persona y el profesional asignado si hay caso; nunca para la escuela.

**Aceptación:** tests del cálculo de puntaje, de la alerta y de que la respuesta va cifrada.

## C5 – Comando de métricas del piloto

**Qué:** `php artisan piloto:metricas --desde=AAAA-MM-DD --hasta=AAAA-MM-DD [--formato=tabla|csv]`
que calcula U1, U2, U3 (si hay datos), R1, R2, R3, E1, E2, E3, E4 y la coincidencia IA–profesional,
con las fórmulas de `docs/plan-evaluacion-piloto.md`.

- Solo totales y proporciones. **Nunca** filas por persona, alias, ids ni `codigo_interno`.
- Supresión: si un numerador o denominador tiene menos de 5 personas, mostrar "< 5" en vez del valor.
- R1 y R2 cuentan solo minutos dentro de la jornada laboral (reusar `JornadaLaboral`).
- Lógica en `MetricasPilotoService`; el comando solo formatea.
- Avance (3 dic 2026): `MetricasPilotoService` y la pantalla `/panel/metricas` (gráficos e impresión) ya existen. Falta el comando `piloto:metricas` y las métricas E1, E3 y E4, que dependen de C1, C4 y C2.

**Aceptación:** tests con factories ficticias que verifiquen cada fórmula y la supresión de grupos pequeños.

## C6 – Producción mínima (infraestructura)

No es código de la app, pero bloquea la Puerta 1:

- ~~Proveedor de SMS~~: el módulo de SMS se retiró (3 de diciembre de 2026). El acceso de la app móvil usa un código por correo; hace falta un SMTP real y un worker de colas.
- Despliegue en AWS con HTTPS, cron de `schedule:run`, worker de colas y `OTP_PEPPER`/`APP_KEY` propios.
- Probar recordatorios locales en teléfonos reales Android e iOS.
- Una semana de prueba con los psicólogos usando casos ficticios.

## Antes de dar por terminado cada cambio

- Tests Pest en verde, solo datos ficticios.
- Documentación actualizada (`docs/plan-modelos.md`, `docs/arquitectura-comun.md`, `docs/api-movil.md`
  o `docs/panel-dashboard.md` según corresponda).
- Marcar la casilla correspondiente en `docs/plan-evaluacion-piloto.md` si aplica.
