/**
 * Significado de cada métrica del piloto. Texto fijo, tomado de docs/plan-evaluacion-piloto.md
 * (preguntas P1 a P4 y tabla de métricas) y de docs/cambios-piloto.md (C1 a C5).
 */
export type FamiliaMetrica = {
    letra: 'U' | 'R' | 'E';
    nombre: string;
    pregunta: string;
    explicacion: string;
};

export type DefinicionMetrica = {
    /** Qué mide, en palabras simples. */
    queMide: string;
    /** Para qué sirve y qué decisión apoya. */
    paraQue: string;
    /** Pregunta o requisito del plan al que responde. */
    referencia: string;
};

export const FAMILIAS: FamiliaMetrica[] = [
    {
        letra: 'U',
        nombre: 'Uso',
        pregunta: 'P1 · ¿Las personas la usan de forma sostenida?',
        explicacion:
            'Miden si la gente se inscribe y sigue respondiendo el check-in. Sin uso no hay nada más que medir.',
    },
    {
        letra: 'R',
        nombre: 'Respuesta',
        pregunta: 'P2 · ¿El sistema responde a tiempo?',
        explicacion:
            'Miden si el equipo de psicólogos contacta a las personas dentro de los plazos acordados y si puede con la carga.',
    },
    {
        letra: 'E',
        nombre: 'Efecto (señales)',
        pregunta:
            'P3 y P4 · ¿Llega a quien no pedía ayuda? ¿Mejora el bienestar?',
        explicacion:
            'Dan señales tempranas de si sirve. No prueban impacto: el piloto no tiene grupo de comparación.',
    },
];

export const GLOSARIO: Record<string, DefinicionMetrica> = {
    U1: {
        queMide:
            'Qué proporción de los días laborales cada persona respondió su check-in. Una respuesta tardía cuenta como respondida.',
        paraQue:
            'Indica si el hábito se sostiene. Un valor bajo sugiere simplificar o mejorar los recordatorios.',
        referencia: 'P1 · Meta propuesta: ≥ 60 %',
    },
    U2: {
        queMide:
            'Cuántas personas inscritas todavía responden en las semanas 7 y 8 del piloto.',
        paraQue:
            'Mide el abandono: quien sigue activo a las 8 semanas muestra un uso sostenido.',
        referencia: 'P1 · Meta propuesta: ≥ 50 %',
    },
    U3: {
        queMide:
            'Qué porcentaje de los funcionarios invitados llegó a inscribirse. El número de invitados se ingresa a mano, porque no vive en el sistema.',
        paraQue:
            'Da contexto de alcance. No tiene meta ni cuenta como éxito o fracaso.',
        referencia: 'P1 · Solo contexto',
    },
    R1: {
        queMide:
            'De los casos rojos, cuántos tuvieron primer contacto (tomado o llamada registrada) a más tardar 30 minutos después de abrirse, contando solo la jornada laboral.',
        paraQue:
            'Es la medida de seguridad principal. Un rojo sin contacto a tiempo detiene el piloto.',
        referencia: 'P2 · Meta: 100 % · RF11 (casos rojos)',
    },
    R2: {
        queMide:
            'Lo mismo que R1 para casos amarillos, con plazo de 2 días hábiles.',
        paraQue: 'Muestra si los casos menos urgentes quedan olvidados.',
        referencia: 'P2 · Meta: ≥ 90 %',
    },
    R3: {
        queMide:
            'Casos abiertos del equipo sobre su cupo total, promedio de las semanas. Es una reconstrucción aproximada: usa el cupo y el profesional asignado de hoy.',
        paraQue:
            'Avisa si hay más casos que capacidad antes de que se note en los tiempos de contacto.',
        referencia: 'P2 · Meta: < 80 % del cupo',
    },
    E1: {
        queMide:
            'De las personas con un caso abierto, cuántas nunca habían consultado a un profesional de salud mental (pregunta opcional del registro).',
        paraQue:
            'Es el hallazgo principal: muestra si la app llega a quien no habría pedido ayuda.',
        referencia: 'P3 · Requiere C1 (pregunta de primera consulta)',
    },
    E2: {
        queMide:
            'Cuánto cambia el porcentaje de días «bien» en las 4 semanas después del caso frente a las 4 semanas antes, en puntos porcentuales (pp). Se cuenta una vez por persona.',
        paraQue:
            'Señal de si el bienestar declarado mejora tras la atención. Es una señal, no una prueba de efecto.',
        referencia: 'P4 · Meta: positiva en la mayoría',
    },
    E3: {
        queMide:
            'Diferencia entre el puntaje del cuestionario de cierre y el de inicio, en las mismas personas.',
        paraQue:
            'Segunda señal de cambio, con un instrumento más formal que el check-in.',
        referencia: 'P4 · RF1.7 · Requiere C4 (cuestionario)',
    },
    E4: {
        queMide:
            'De las derivaciones (ACHS, Mutual, IST u otras), en cuántas la persona llegó al destino, según registra el profesional.',
        paraQue:
            'Muestra si la derivación sirve de algo o se pierde en el camino.',
        referencia: 'P3 · Meta: ≥ 50 % · Requiere C2 (seguimiento)',
    },
    IA: {
        queMide:
            'Orientaciones de la IA que el profesional confirmó sobre las que revisó.',
        paraQue:
            'Solo informativa y sin meta. Hoy la IA está desactivada en el piloto.',
        referencia: 'Módulo futuro · docs/ia-modulo-futuro.md',
    },
};
