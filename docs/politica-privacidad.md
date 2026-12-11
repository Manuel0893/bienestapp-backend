# Política de privacidad de Bienestapp

**Versión 1.4 (versión preliminar) · 11 de diciembre de 2026**

> Versión preliminar de la etapa de pruebas, enmarcada en las buenas prácticas legales de Raen Tech; conviene que la revise un abogado antes del lanzamiento general. La fuente que se muestra en la app es
> `bienestapp-movil/src/constants/politica-privacidad.ts`; si cambias este texto, cambia también ese archivo y
> sube la versión en los dos lados (`POLITICA_VERSION` en la app y `config('privacidad.version')` en el backend).
> Cambio de la versión 1.4: se ajustó la redacción de la institución de prevención y del personal designado, la base de protección de la integridad, la conservación del registro clínico y se retiró el párrafo sobre reclamos ante la Agencia.
> Cambio de la versión 1.3: durante el piloto no se usa inteligencia artificial (ver `docs/ia-modulo-futuro.md`) y el nombre, el RUT y el
> teléfono pasan a ser obligatorios. `config('privacidad.version')` y `POLITICA_VERSION` de la app móvil están en 1.4: despliega backend y app juntos,
> porque el registro rechaza una versión distinta.
> También cambió el acceso: la app ya no usa SMS; el código de un solo uso llega por correo, y se retiró el módulo de contactos de confianza.
> Datos por completar: correo de privacidad, domicilio y plazo de conservación del registro clínico.

## 1. Quiénes somos y qué cubre esta política

Bienestapp es una aplicación de seguimiento de bienestar para los trabajadores, operada por Raen Tech. Esta política explica qué datos tratamos, para qué, cómo los protegemos y qué derechos tienes. Es una versión preliminar, propia de la etapa de pruebas, y se enmarca en las buenas prácticas legales que Raen Tech establece para el tratamiento de datos personales.

Se basa en la Ley N° 19.628 sobre protección de la vida privada, la Ley N° 21.719 sobre protección de los datos personales (que entra en plena vigencia el 1 de diciembre de 2026), la Ley N° 20.584 sobre derechos y deberes de las personas en la atención de salud, y en estándares internacionales como el Reglamento General de Protección de Datos de la Unión Europea (RGPD) y las normas ISO/IEC 27001 y 27701.

## 2. Qué datos recopilamos

- **Para ingresar:** tu correo electrónico. Confirmamos que es tuyo con un código de un solo uso que te enviamos por correo.
- **Obligatorios:** tu nombre completo, tu RUT y tu número de teléfono. Los pedimos para tener una ficha completa y poder ubicarte ante una emergencia real; solo se consultan en ese caso, con tu permiso.
- **Tu perfil:** un alias (no tiene que ser tu nombre), comuna, rubro, rango de edad, los días y el horario de tu jornada laboral y la hora de tu recordatorio.
- **Tus check-ins:** cómo te sientes (bien o mal), el motivo que eliges cuando no te sientes bien (sobrecarga laboral, convivencia laboral, un problema personal en el hogar u otro motivo que tú explicas) y una descripción si quieres escribirla (obligatoria solo si eliges «otro»).
- **Lo que registra el equipo profesional** cuando se abre un caso: seguimiento, notas clínicas, llamadas y derivaciones.
- **Datos técnicos:** identificador y nombre de tu teléfono y fechas de uso, para proteger tu cuenta.

Tus respuestas pueden revelar información sobre tu salud física o mental. Son datos sensibles y los tratamos con el máximo cuidado.

No accedemos a tu ubicación, a los contactos de tu teléfono, a tu cámara ni a tu micrófono.

## 3. Para qué los usamos

- Hacer un seguimiento de tu bienestar dentro de tu jornada laboral.
- Detectar cuándo podrías necesitar apoyo para que un profesional especializado atienda tu caso.
- Atender el botón de ayuda el cual acciona el protocolo correspondiente segun cada organizacion y se deriva con la institución de prevencion (ACHS, Mutual de Seguridad CChC o IST) que gestiona la atención.
- Solo con tu permiso: usar tu identidad real para ubicarte en una emergencia.
- Cuidar la seguridad de tu cuenta y cumplir obligaciones legales.

No usamos tus datos para publicidad, no los vendemos y no los usamos para evaluar tu desempeño laboral.

## 4. Por qué podemos tratar tus datos

- Tu **consentimiento**, que es libre, informado y específico. Para datos de salud es expreso. Puedes retirarlo cuando quieras desde tu Perfil, sin que afecte lo ya realizado.
- La **protección de tu integridad** ante una emergencia.
- El **cumplimiento de obligaciones legales**, incluida la reserva de la información clínica.

## 5. Seguimiento solo dentro de tu jornada

Solo hacemos seguimiento de lo que ocurre dentro de la jornada laboral que tú indicas. Fuera de ella no registramos check-ins omitidos ni funciona el botón de ayuda.

Bienestapp no reemplaza la atención de urgencia ni la de tu institución de prevención. Las decisiones sobre tu atención y las derivaciones las toma la institución de prevención que corresponda (ACHS, Mutual de Seguridad CChC o IST), con sus propios recursos clínicos.

## 6. Quién puede ver tus datos

- Tu identidad real (correo, nombre, RUT y teléfono) se guarda **separada** de tu perfil. El equipo te ve por tu alias.
- **Personal designado:** el profesional especializado asignado a tu caso. Las notas clínicas solo las ve él.
- **Supervisores:** ven los casos y la carga del equipo para organizar la atención, pero no las notas clínicas de otros profesionales.
- Tu identidad real solo puede consultarse en un caso de riesgo medio o alto, si diste tu permiso, y la consulta queda registrada con el motivo y el nombre del profesional.
- **Tu empleador no tiene acceso** a tus respuestas ni a tus casos.
- **Instituciones de prevención y derivación** (ACHS, Mutual de Seguridad CChC, IST): solo compartiremos tus datos con ellas si es necesario para tu atención, y te lo informaremos.
- **Proveedores tecnológicos** (alojamiento y envío de correos): tratan datos por encargo nuestro, bajo deber de confidencialidad y solo para prestar el servicio.

## 7. Inteligencia artificial y decisiones automatizadas

**En esta etapa Bienestapp no usa inteligencia artificial.** Ningún dato tuyo (check-ins, notas ni mensajes) se envía a un proveedor de IA, y no hay un asistente de conversación. Si más adelante incorporamos una IA, te lo informaremos con anticipación, te pediremos un permiso aparte, que podrás retirar cuando quieras, y actualizaremos esta política antes de usarla.

Lo que sí es automático son las reglas del sistema: puede abrir un caso a partir de tus check-ins (por ejemplo, varios días seguidos sintiéndote mal o sin responder) o cuando usas el botón de ayuda. No emite diagnósticos y no decide por sí solo: en situaciones de riesgo alto la atención la hace siempre una persona, y un profesional designado revisa cada caso. Las decisiones de atención y derivación corresponden a la institución de prevención que corresponda en cada situación.

## 8. Transferencias internacionales

Algunos proveedores, como Amazon Web Services, pueden procesar datos fuera de Chile. Solo trabajamos con proveedores que ofrezcan garantías adecuadas de protección y confidencialidad.

## 9. Cómo protegemos tu información

- **Separación de la identidad:** tu correo, nombre, RUT y teléfono viven aparte de tu perfil y solo se unen mediante un código interno.
- **Cifrado** de los datos más sensibles: correo, teléfono, nombre, RUT, notas clínicas y llamadas.
- Comunicación cifrada entre la app y nuestros servidores, y tu sesión guardada en el almacenamiento seguro del teléfono.
- Acceso por roles y registro de las consultas de identidad.
- Códigos de acceso de un solo uso por correo y límites contra intentos de acceso abusivos.

Ningún sistema es infalible. Si ocurre una brecha de seguridad que afecte tus datos, te lo informaremos y lo comunicaremos a la autoridad, como exige la ley.

## 10. Cuánto tiempo guardamos tus datos

- Mientras tengas tu cuenta.
- Si eliminas tu cuenta, tu perfil deja de ser visible de inmediato. Tu identidad y tus dispositivos se eliminan definitivamente cuando un administrador lo ordena.
- El registro clínico (casos y notas) se archiva, por su carácter de respaldo y reserva. Después se elimina o se anonimiza.
- Los códigos de acceso vencidos se borran periódicamente.

## 11. Tus derechos

Tienes derecho a acceder a tus datos, rectificarlos, pedir su supresión, oponerte a un tratamiento, pedir su portabilidad, bloquearlos temporalmente y no ser objeto de decisiones basadas únicamente en tratamiento automatizado.

Desde la app puedes cambiar tu perfil y tu jornada, dar o retirar permisos y eliminar tu cuenta. Para lo demás, como pedir una copia de tus datos, escríbenos a **informaciones@raentech.cl**. Respondemos dentro de los plazos legales y sin costo.

## 12. Personas menores de edad

Bienestapp es solo para personas mayores de 18 años. No recopilamos a sabiendas datos de menores de edad.

## 13. Cambios a esta política

Si cambiamos esta política te avisaremos en la app y, cuando corresponda, te pediremos aceptar la nueva versión. La versión y la fecha figuran al inicio.

## 14. Contacto

Responsable: Raen Tech. Para consultas, solicitudes de privacidad o contacto con la empresa, escribe a **informaciones@raentech.cl**.
