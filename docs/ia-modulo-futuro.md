# Módulo de IA: aislado para una implementación futura

Fecha: 3 de diciembre de 2026. **El piloto corre sin IA**: no hay presupuesto para contratar un proveedor. El código de la IA se conserva, pero queda apagado y aislado detrás de un solo interruptor.

## Estado actual: apagada

`ASISTENTE_IA_HABILITADO=false` (valor por defecto en `config/asistente.php` y `.env.example`). Con ella apagada:

| Parte                        | Comportamiento                                                                                                                                  |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| Orientación tras el check-in | No se encola ningún job ni se llama a un proveedor (`CheckInService`, `OrientacionService`).                                                    |
| Chat de apoyo                | `GET /api/v1/asistente` responde `disponible: false, motivo: "apagado"`; la app puede ocultar la opción.                                        |
| Permiso «usar_asistente_ia»  | No aparece en `/catalogos` ni en `/consentimientos`; otorgarlo da 404; en el registro se ignora sin fallar (`TipoConsentimiento::disponibles`). |
| Panel                        | La sección de orientación solo aparece si existen orientaciones guardadas; no se generan nuevas.                                                |
| Métricas                     | «Coincidencia IA–profesional» sale «Pendiente: IA desactivada».                                                                                 |
| Triaje                       | No cambia: el triaje es por reglas, sin IA. Ninguna regla de riesgo depende de ella.                                                            |

Los datos de IA ya guardados (`orientaciones_ia`, `conversaciones_ia`, `mensajes_ia`) no se tocan.

## Qué hay que hacer para activarla más adelante

1. Contratar un proveedor y fijar `ASISTENTE_IA_DRIVER` (hoy `bedrock`, con `BEDROCK_MODEL_ID` y `AWS_BEARER_TOKEN_BEDROCK`). El driver `log` es solo simulación y no arranca en producción.
2. Poner `ASISTENTE_IA_HABILITADO=true`.
3. Volver a incorporar a la política de privacidad la sección de IA (la versión 1.2 la tenía; la 1.3 declara que no se usa IA), subir la versión y pedir un permiso nuevo a las personas.
4. Validar con el equipo psicológico los prompts (`resources/prompts/`) y la regla «nunca en casos rojos».
5. Repetir las pruebas de seguridad y privacidad del módulo (`AsistenteIaTest`, `OrientacionIaTest`) y evaluarlo como un cambio nuevo, fuera de este piloto.

## Piezas del módulo

`AsistenteService`, `OrientacionService`, `ProveedorIa` (`LogProveedorIa`, `BedrockProveedorIa`), job `GenerarOrientacionIa`, `AsistenteController` (API), `OrientacionIaController` (panel), tablas de IA y `config/asistente.php`.
