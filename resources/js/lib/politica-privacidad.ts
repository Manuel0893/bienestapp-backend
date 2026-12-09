/**
 * Política de privacidad que se muestra en la portada (generada desde docs/politica-privacidad.md).
 * Los textos «**...**» van en negrita. Si cambias el documento, actualiza este archivo y la app móvil.
 * Versión preliminar (etapa de pruebas), enmarcada en las buenas prácticas legales de Raen Tech.
 */
export const POLITICA_VERSION_PORTADA = '1.3 (versión preliminar)';
export const POLITICA_FECHA_PORTADA = '3 de diciembre de 2026';

export type BloquePolitica =
    | { tipo: 'p'; texto: string }
    | { tipo: 'lista'; items: string[] };

export const POLITICA_SECCIONES: {
    titulo: string;
    bloques: BloquePolitica[];
}[] = [
    {
        titulo: '1. Quiénes somos y qué cubre esta política',
        bloques: [
            {
                tipo: 'p',
                texto: 'Bienestapp es una aplicación de seguimiento de bienestar para personas trabajadoras, operada por Raen Tech (el «Responsable»). Esta política explica qué datos tratamos, para qué, cómo los protegemos y qué derechos tienes. Es una versión preliminar, propia de la etapa de pruebas, y se enmarca en las buenas prácticas legales que Raen Tech establece para el tratamiento de datos personales.',
            },
            {
                tipo: 'p',
                texto: 'Se basa en la Ley N° 19.628 sobre protección de la vida privada, la Ley N° 21.719 sobre protección de los datos personales (que entra en plena vigencia el 1 de diciembre de 2026), la Ley N° 20.584 sobre derechos y deberes de las personas en la atención de salud, y en estándares internacionales como el Reglamento General de Protección de Datos de la Unión Europea (RGPD) y las normas ISO/IEC 27001 y 27701.',
            },
        ],
    },
    {
        titulo: '2. Qué datos recopilamos',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    '**Para ingresar:** tu correo electrónico. Confirmamos que es tuyo con un código de un solo uso que te enviamos por correo.',
                    '**Obligatorios:** tu nombre completo, tu RUT y tu número de teléfono. Los pedimos para tener una ficha completa y poder ubicarte ante una emergencia real; solo se consultan en ese caso, con tu permiso.',
                    '**Tu perfil:** un alias (no tiene que ser tu nombre), comuna, rubro, rango de edad, los días y el horario de tu jornada laboral y la hora de tu recordatorio.',
                    '**Tus check-ins:** cómo te sientes (bien o mal), el motivo que eliges cuando no te sientes bien (sobrecarga laboral, convivencia laboral, un problema personal en el hogar u otro motivo que tú explicas) y una descripción si quieres escribirla (obligatoria solo si eliges «otro»).',
                    '**Lo que registra el equipo profesional** cuando se abre un caso: seguimiento, notas clínicas, llamadas y derivaciones.',
                    '**Datos técnicos:** identificador y nombre de tu teléfono y fechas de uso, para proteger tu cuenta.',
                ],
            },
            {
                tipo: 'p',
                texto: 'Tus respuestas pueden revelar información sobre tu salud física o mental. Son datos sensibles y los tratamos con el máximo cuidado.',
            },
            {
                tipo: 'p',
                texto: 'No accedemos a tu ubicación, a los contactos de tu teléfono, a tu cámara ni a tu micrófono.',
            },
        ],
    },
    {
        titulo: '3. Para qué los usamos',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    'Hacer un seguimiento de tu bienestar dentro de tu jornada laboral.',
                    'Detectar cuándo podrías necesitar apoyo para que un profesional de salud mental se haga cargo.',
                    'Atender el botón de ayuda y avisar a tu institución de prevención (ACHS, Mutual de Seguridad CChC o IST), que es quien decide y gestiona la atención.',
                    'Solo con tu permiso: usar tu identidad real para ubicarte en una emergencia.',
                    'Cuidar la seguridad de tu cuenta y cumplir obligaciones legales.',
                ],
            },
            {
                tipo: 'p',
                texto: 'No usamos tus datos para publicidad, no los vendemos y no los usamos para evaluar tu desempeño laboral.',
            },
        ],
    },
    {
        titulo: '4. Por qué podemos tratar tus datos',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    'Tu **consentimiento**, que es libre, informado y específico. Para datos de salud es expreso. Puedes retirarlo cuando quieras desde tu Perfil, sin que afecte lo ya realizado.',
                    'La **protección de tu vida o tu salud** en una emergencia, cuando no puedas decidir por ti.',
                    'El **cumplimiento de obligaciones legales**, incluida la reserva de la información clínica.',
                ],
            },
        ],
    },
    {
        titulo: '5. Seguimiento solo dentro de tu jornada',
        bloques: [
            {
                tipo: 'p',
                texto: 'Solo hacemos seguimiento de lo que ocurre dentro de la jornada laboral que tú indicas. Fuera de ella no registramos check-ins omitidos ni funciona el botón de ayuda.',
            },
            {
                tipo: 'p',
                texto: 'Bienestapp no reemplaza la atención de urgencia ni la de tu institución de prevención. Las decisiones sobre tu atención y las derivaciones las toma la institución de prevención que corresponda (ACHS, Mutual de Seguridad CChC o IST), con sus propios recursos clínicos.',
            },
        ],
    },
    {
        titulo: '6. Quién puede ver tus datos',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    'Tu identidad real (correo, nombre, RUT y teléfono) se guarda **separada** de tu perfil. El equipo te ve por tu alias.',
                    '**Profesionales de salud mental:** el profesional asignado a tu caso. Las notas clínicas solo las ve él.',
                    '**Supervisores:** ven los casos y la carga del equipo para organizar la atención, pero no las notas clínicas de otros profesionales.',
                    'Tu identidad real solo puede consultarse en un caso de riesgo medio o alto, si diste tu permiso, y la consulta queda registrada con el motivo y el nombre del profesional.',
                    '**Tu empleador no tiene acceso** a tus respuestas ni a tus casos.',
                    '**Instituciones de derivación** (Mutual, red pública, líneas de ayuda): solo compartiremos tus datos con ellas si es necesario para tu atención, y te lo informaremos.',
                    '**Proveedores tecnológicos** (alojamiento y envío de correos): tratan datos por encargo nuestro, bajo deber de confidencialidad y solo para prestar el servicio.',
                ],
            },
        ],
    },
    {
        titulo: '7. Inteligencia artificial y decisiones automatizadas',
        bloques: [
            {
                tipo: 'p',
                texto: '**En esta etapa Bienestapp no usa inteligencia artificial.** Ningún dato tuyo (check-ins, notas ni mensajes) se envía a un proveedor de IA, y no hay un asistente de conversación. Si más adelante incorporamos una IA, te lo informaremos con anticipación, te pediremos un permiso aparte, que podrás retirar cuando quieras, y actualizaremos esta política antes de usarla.',
            },
            {
                tipo: 'p',
                texto: 'Lo que sí es automático son las reglas del sistema: puede abrir un caso a partir de tus check-ins (por ejemplo, varios días seguidos sintiéndote mal o sin responder) o cuando usas el botón de ayuda. No emite diagnósticos y no decide por sí solo: en situaciones de riesgo alto la atención la hace siempre una persona, y un profesional designado revisa cada caso. Las decisiones de atención y derivación corresponden a la institución de prevención que corresponda en cada situación.',
            },
        ],
    },
    {
        titulo: '8. Transferencias internacionales',
        bloques: [
            {
                tipo: 'p',
                texto: 'Algunos proveedores, como Amazon Web Services, pueden procesar datos fuera de Chile. Solo trabajamos con proveedores que ofrezcan garantías adecuadas de protección y confidencialidad.',
            },
        ],
    },
    {
        titulo: '9. Cómo protegemos tu información',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    '**Separación de la identidad:** tu correo, nombre, RUT y teléfono viven aparte de tu perfil y solo se unen mediante un código interno.',
                    '**Cifrado** de los datos más sensibles: correo, teléfono, nombre, RUT, notas clínicas y llamadas.',
                    'Comunicación cifrada entre la app y nuestros servidores, y tu sesión guardada en el almacenamiento seguro del teléfono.',
                    'Acceso por roles y registro de las consultas de identidad.',
                    'Códigos de acceso de un solo uso por correo y límites contra intentos de acceso abusivos.',
                ],
            },
            {
                tipo: 'p',
                texto: 'Ningún sistema es infalible. Si ocurre una brecha de seguridad que afecte tus datos, te lo informaremos y lo comunicaremos a la autoridad, como exige la ley.',
            },
        ],
    },
    {
        titulo: '10. Cuánto tiempo guardamos tus datos',
        bloques: [
            {
                tipo: 'lista',
                items: [
                    'Mientras tengas tu cuenta.',
                    'Si eliminas tu cuenta, tu perfil deja de ser visible de inmediato. Tu identidad y tus dispositivos se eliminan definitivamente cuando un administrador lo ordena.',
                    'El registro clínico (casos y notas) se conserva por **[plazo por definir]**, por su carácter de respaldo y reserva. Después se elimina o se anonimiza.',
                    'Los códigos de acceso vencidos se borran periódicamente.',
                ],
            },
        ],
    },
    {
        titulo: '11. Tus derechos',
        bloques: [
            {
                tipo: 'p',
                texto: 'Tienes derecho a acceder a tus datos, rectificarlos, pedir su supresión, oponerte a un tratamiento, pedir su portabilidad, bloquearlos temporalmente y no ser objeto de decisiones basadas únicamente en tratamiento automatizado.',
            },
            {
                tipo: 'p',
                texto: 'Desde la app puedes cambiar tu perfil y tu jornada, dar o retirar permisos y eliminar tu cuenta. Para lo demás, como pedir una copia de tus datos, escríbenos a **informaciones@raentech.cl**. Respondemos dentro de los plazos legales y sin costo.',
            },
            {
                tipo: 'p',
                texto: 'Si crees que no respetamos tus derechos, puedes reclamar ante la Agencia de Protección de Datos Personales o ante los tribunales de justicia.',
            },
        ],
    },
    {
        titulo: '12. Personas menores de edad',
        bloques: [
            {
                tipo: 'p',
                texto: 'Bienestapp es solo para personas mayores de 18 años. No recopilamos a sabiendas datos de menores de edad.',
            },
        ],
    },
    {
        titulo: '13. Cambios a esta política',
        bloques: [
            {
                tipo: 'p',
                texto: 'Si cambiamos esta política te avisaremos en la app y, cuando corresponda, te pediremos aceptar la nueva versión. La versión y la fecha figuran al inicio.',
            },
        ],
    },
    {
        titulo: '14. Contacto',
        bloques: [
            {
                tipo: 'p',
                texto: 'Responsable: Raen Tech. Para consultas, solicitudes de privacidad o contacto con la empresa, escribe a **informaciones@raentech.cl**. Domicilio: **[por definir]**.',
            },
        ],
    },
];
