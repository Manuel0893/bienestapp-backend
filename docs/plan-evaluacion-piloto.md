# Plan de evaluación del piloto – Bienestapp

Versión preliminar del 2 de diciembre de 2026, para revisar con el equipo de psicólogos e informáticos.
Versión editable: https://claude.ai/artifact/NAPtRSWuaAeJ8NeZfgicJv (si difieren, manda el documento en línea).

Define, antes de empezar, qué mediremos, contra qué lo compararemos y qué resultado consideraremos
un éxito, para que las conclusiones no dependan de cómo salgan los datos.

## Qué puede y qué no puede afirmar el piloto

El piloto demuestra **factibilidad y señales tempranas**, no impacto. Con unas decenas de participantes,
sin grupo de comparación y durante 12 semanas, ningún resultado permitiría decir que la app reduce
licencias o mejora la salud mental.

| Peldaño         | Pregunta                                | Qué se puede afirmar                                                                                    | Qué hace falta                                             | Cuándo                           |
| --------------- | --------------------------------------- | ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------- | -------------------------------- |
| 1. Factibilidad | ¿Funciona en condiciones reales?        | "La usan, el sistema responde a tiempo y los psicólogos pueden operarla"                                | Este piloto                                                | Marzo a mayo de 2027             |
| 2. Señales      | ¿Hay indicios de que ayuda?             | "Detecta a personas que no habían consultado; el bienestar declarado tiende a mejorar tras la atención" | Este piloto, con línea base y cuestionario antes y después | Al cierre del piloto             |
| 3. Efecto       | ¿Ayuda más que no usarla?               | "Quienes la usan mejoran más que un grupo comparable"                                                   | Estudio con grupo de comparación, junto a una universidad  | SUSESO, segundo semestre de 2027 |
| 4. Impacto      | ¿Cambia indicadores de la organización? | "Reduce licencias o mejora el riesgo psicosocial (CEAL-SM)"                                             | Varios establecimientos durante al menos un año            | 2028 en adelante                 |

En Semilla Inicia se postula al peldaño 1 y se promete evidencia del 2. Cualquier frase que suene al
peldaño 4 se corrige antes de enviar. Se fijan por escrito antes de empezar: métricas, fórmulas y metas;
qué es éxito y qué es fracaso; y que todos los resultados se reportan, también los malos.

## Preguntas e hipótesis

| N°  | Pregunta                                         | Hipótesis                                                                         | Peldaño      |
| --- | ------------------------------------------------ | --------------------------------------------------------------------------------- | ------------ |
| P1  | ¿Las personas la usan de forma sostenida?        | La mayoría responde en sus días laborales y sigue activa a las 8 semanas          | Factibilidad |
| P2  | ¿El sistema responde a tiempo?                   | Amarillos y rojos llegan a un profesional dentro de los plazos acordados          | Factibilidad |
| P3  | ¿Llega a quien no habría pedido ayuda?           | Parte de las personas con caso abierto nunca había consultado                     | Señales      |
| P4  | ¿El bienestar declarado mejora tras la atención? | Más días "bien" después del caso que antes, y mejora en el cuestionario de cierre | Señales      |

## Diseño

12 semanas con funcionarios voluntarios de la Escuela Arica College (marzo a mayo de 2027), con
preparación de diciembre a febrero.

| Fase        | Cuándo                | Qué ocurre                                                        |
| ----------- | --------------------- | ----------------------------------------------------------------- |
| Preparación | dic. 2026 a feb. 2027 | Acuerdo con la escuela, cambios al sistema, prueba con psicólogos |
| Puerta 1    | Antes de la semana 1  | Acuerdo firmado, metas acordadas, sistema probado                 |
| Línea base  | Semanas 1 y 2         | Cuestionario de inicio, check-ins, solo reglas de riesgo          |
| Operación   | Semanas 3 a 10        | Triaje completo, atención de casos, monitoreo semanal             |
| Cierre      | Semanas 11 y 12       | Cuestionario de cierre, cálculo de métricas, informe              |
| Puerta 2    | Semana 12             | Decisión: continuar, ajustar, revisar o detener                   |

La regla de detención está activa durante todo el piloto.

## Métricas

| ID  | Métrica                       | Fórmula                                                                                 | Fuente                              | Meta propuesta          |
| --- | ----------------------------- | --------------------------------------------------------------------------------------- | ----------------------------------- | ----------------------- |
| U1  | Adherencia                    | Check-ins respondidos ÷ días laborales de la jornada de cada persona                    | `check_ins`, jornada en `app_users` | ≥ 60%                   |
| U2  | Retención                     | Personas con ≥ 1 check-in en semanas 7 y 8 ÷ inscritas                                  | `check_ins`                         | ≥ 50%                   |
| U3  | Inscripción                   | Inscritas ÷ funcionarios invitados                                                      | Registro e invitaciones             | Contexto                |
| R1  | Tiempo a contacto en rojo     | Apertura del caso → primer evento `tomado` o `llamada_registrada`, dentro de la jornada | `casos`, `caso_eventos`             | 100% en ≤ 30 min        |
| R2  | Tiempo a contacto en amarillo | Igual que R1 para amarillos                                                             | `casos`, `caso_eventos`             | 90% en ≤ 2 días hábiles |
| R3  | Carga del equipo              | Casos abiertos por profesional ÷ cupo, promedio semanal                                 | `casos`, `profesionales`            | < 80%                   |
| E1  | Primera consulta              | Con caso abierto que nunca habían consultado ÷ con caso abierto                         | Pregunta nueva del registro         | Hallazgo principal      |
| E2  | Evolución tras la atención    | % días "bien" 4 semanas después del caso − % 4 semanas antes                            | `check_ins`, `casos`                | Positiva en la mayoría  |
| E3  | Cambio en el cuestionario     | Puntaje de cierre − puntaje de inicio, mismas personas                                  | Cuestionario nuevo                  | Promedio positivo       |
| E4  | Derivaciones concretadas      | Derivaciones donde la persona llegó ÷ derivaciones                                      | Evento de seguimiento nuevo         | ≥ 50%                   |

Sin meta: coincidencia IA–profesional (orientaciones confirmadas ÷ revisadas, `orientaciones_ia`).
Regla de reporte: ningún resultado para grupos de menos de 5 personas.

## Comparaciones y línea base

- Persona contra sí misma: últimos 7 días contra su línea base personal (triaje, E2).
- Antes contra después: cuestionario de inicio contra cierre (E3).
- Contra una meta acordada antes: U1, U2, R1, R2, R3. La meta no se ajusta después.
- IA contra profesional: solo informativo.
- Escuela contra sí misma: licencias por salud mental en totales agregados contra los mismos meses de 2026; solo contexto.

Semanas 1 y 2 = línea base: solo reglas fijas de riesgo; las tendencias personales se evalúan desde la semana 3.

## Criterios de éxito y decisión

| Resultado           | Condición                                                          | Decisión                                                 |
| ------------------- | ------------------------------------------------------------------ | -------------------------------------------------------- |
| Continuar y escalar | U1 y U2 en meta, R1 en todos los rojos, E1 muestra personas nuevas | Postular al peldaño 3 y ofrecer a otros establecimientos |
| Ajustar y repetir   | Adherencia bajo meta, respuesta y seguridad en meta                | Entrevistas, simplificar, piloto corto                   |
| Revisar el enfoque  | E1 sin personas nuevas o participantes dicen que no aporta         | Replantear la propuesta de valor                         |
| Detener             | Un rojo sin contacto en plazo o un incidente de privacidad         | Pausar de inmediato y corregir la causa                  |

## Cambios al sistema antes de empezar

Ver `docs/cambios-piloto.md` (especificación técnica).

## Ética, privacidad y conflictos de interés

- Participación voluntaria, sin consecuencias laborales; la dirección lo declara por escrito.
- Consentimiento del piloto además de la política de privacidad.
- La escuela solo ve totales (mínimo 5 personas por grupo).
- El autor, como encargado de Enlaces, no accede a datos individuales ni a casos.
- Psicólogos fuera de la jerarquía de la escuela.
- Casos rojos según RF11; los de origen laboral pueden derivarse a la Mutual de Seguridad CChC.
- Si luego se presenta como investigación (peldaño 3), pasa por un comité de ética.

## Riesgos

| Riesgo                                           | Mitigación                                                                                       |
| ------------------------------------------------ | ------------------------------------------------------------------------------------------------ |
| El contrato del autor termina en febrero de 2027 | Acuerdo de piloto entre la escuela y Raen Tech como instituciones, antes del fin del año escolar |
| Pocos inscritos                                  | Presentación en consejo de profesores, inscripción simple                                        |
| Abandono del check-in                            | Recordatorios dentro de la jornada; entrevistar a quienes abandonan                              |
| Desconfianza                                     | Reglas de privacidad explicadas por los psicólogos, no por la dirección                          |
| Más casos que capacidad                          | Cupos, derivación a la Mutual y red pública, regla de detención                                  |
| Lectura optimista                                | Criterios fijados antes y escalera de evidencia                                                  |
| Fallas técnicas                                  | Prueba previa con el equipo y monitoreo diario                                                   |

## Decisiones pendientes con el equipo psicológico

- [ ] Cuestionario de inicio y cierre, y cómo actuar si un puntaje indica riesgo.
- [ ] Metas de tiempo para rojos y amarillos (R1, R2).
- [ ] Umbrales del triaje por tendencia.
- [ ] Cupo por profesional y turnos de guardia.
- [ ] Texto del consentimiento del piloto.
- [ ] Qué hacer con quien pide ayuda fuera de su jornada.
- [ ] Número de participantes y duración final (se supone 12 semanas).
