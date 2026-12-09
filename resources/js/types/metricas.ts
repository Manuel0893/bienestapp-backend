/** Una métrica del piloto (ver MetricasPilotoService::calcular). Nunca trae datos de personas. */
export type MetricaPiloto = {
    id: string;
    nombre: string;
    valor: number | null;
    unidad: '%' | 'pp' | 'min';
    meta: string;
    /** Fórmula en lenguaje simple. */
    formula: string;
    /** Numerador y denominador (null si el resultado está oculto o no aplica). */
    numerador: number | null;
    denominador: number | null;
    cumple: boolean | null;
    /** Personas en que se basa el resultado; null si está oculto. */
    personas: number | null;
    estado: 'ok' | 'suprimida' | 'pendiente' | 'sin_datos';
    nota: string;
};

export type InformePiloto = {
    periodo: { desde: string; hasta: string };
    minimo_grupo: number;
    metricas: MetricaPiloto[];
    series: {
        adherencia_semanal: { inicio: string; valor: number | null }[];
        casos_semanales: {
            inicio: string;
            amarillo: number;
            rojo: number;
            resueltos: number;
        }[];
        estados: {
            suprimida: boolean;
            personas: number;
            filas: { estado: string; etiqueta: string; total: number }[];
        };
        derivaciones: {
            destino: string;
            total: number | null;
            suprimido: boolean;
        }[];
        carga_semanal: { inicio: string; valor: number | null }[];
        tabla_semanal: {
            semana: number;
            inicio: string;
            adherencia: number | null;
            amarillos: number;
            rojos: number;
            resueltos: number;
            carga: number | null;
        }[];
    };
};
