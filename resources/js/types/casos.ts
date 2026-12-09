export type NivelCaso = 'amarillo' | 'rojo';

export type EstadoCaso =
    | 'nuevo'
    | 'en_contacto'
    | 'en_seguimiento'
    | 'derivado'
    | 'cerrado';

/** Un caso tal como lo entrega `CasoResource`. El usuario se identifica solo por su alias. */
export type Caso = {
    id: number;
    nivel: NivelCaso;
    nivel_etiqueta: string;
    estado: EstadoCaso;
    estado_etiqueta: string;
    alias: string;
    comuna: string | null;
    cuenta_eliminada: boolean;
    profesional?: string | null;
    motivos?: string[];
    creado_at: string;
    cerrado_at: string | null;
    puede_tomar: boolean;
    puede_gestionar: boolean;
    puede_iniciar_seguimiento: boolean;
    puede_registrar_llamada: boolean;
    puede_habilitar_ayuda: boolean;
    puede_reabrir: boolean;
    puede_reasignar: boolean;
};

export type CasoEvento = {
    id: number;
    tipo: string;
    tipo_etiqueta: string;
    detalle: string | null;
    autor: string;
    destino: string | null;
    creado_at: string;
};

export type NotaClinica = {
    id: number;
    contenido: string;
    autor: string | null;
    creado_at: string;
};

/** Destino al que se puede derivar un caso (nacional o de la comuna del usuario). */
export type Destino = {
    id: number;
    nombre: string;
    telefono: string | null;
};

/** Profesional al que un supervisor puede reasignar un caso, con su carga. */
export type Candidato = {
    id: number;
    nombre: string;
    abiertos: number;
    limite: number;
};

/** Si se puede consultar la identidad real en este caso (ver CasoPolicy::verIdentidadEmergencia). */
export type Emergencia = {
    disponible: boolean;
    consentimiento: boolean;
};

/** Datos personales que entrega el protocolo de emergencia. Nunca vienen con la página. */
export type IdentidadRevelada = {
    nombre_completo: string | null;
    rut: string | null;
    telefono: string;
};

export type Opcion = {
    valor: string;
    etiqueta: string;
};

export type FiltrosCasos = {
    nivel: NivelCaso | null;
    estado: EstadoCaso | null;
    asignacion: 'mios' | 'sin_asignar' | null;
};

/** Respuesta paginada de un ResourceCollection de Laravel. */
export type Paginado<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
};

/** Cifras del dashboard (ver ResumenPanelService::resumen). */
export type ResumenPanel = {
    sin_asignar: { total: number; rojos: number; criticos: number };
    mis_casos: {
        total: number;
        rojos: number;
        limite: number;
        con_cupo: boolean;
        requieren_accion: number;
    };
    guardia: {
        mi_rol: string | null;
        profesionales: { nombre: string; rol: string; soy_yo: boolean }[];
    };
};

/** Turno de guardia con sus profesionales (ver TurnoController). */
export type Turno = {
    id: number;
    inicio: string;
    fin: string;
    vigente: boolean;
    editable: boolean;
    profesionales: {
        id: number;
        nombre: string;
        rol: string;
        soy_yo: boolean;
    }[];
};

/** Profesional que se puede asignar a un turno (solo lo reciben los supervisores). */
export type ProfesionalOpcion = {
    id: number;
    nombre: string;
};

/** Caso del dashboard que lleva esperando más de lo tolerable sin que nadie lo tome. */
export type CasoPorAtender = Caso & { espera_critica: boolean };

/** Caso propio sin actividad reciente. */
export type CasoSinActividad = Caso & { ultima_actividad_at: string };

/** Carga de un profesional (vista de supervisor, ver EstadisticasPanelService::equipo). */
export type FilaEquipo = {
    nombre: string;
    abiertos: number;
    rojos: number;
    limite: number;
    en_guardia: string | null;
};

/** Estadísticas del equipo (ver EstadisticasPanelService::estadisticas). */
export type EstadisticasPanel = {
    dias: number;
    abiertos: number;
    nuevos: number;
    cerrados: number;
    semanas: { inicio: string; amarillo: number; rojo: number }[];
    primer_contacto_minutos: { rojo: number | null; amarillo: number | null };
    derivaciones: { destino: string; total: number }[];
};

/** A quién se puede llamar desde un caso rojo; `telefono` solo existe en servicios de emergencia. */
export type DestinatarioLlamada = {
    valor: string;
    etiqueta: string;
    telefono: string | null;
};

/** Llamada registrada en un caso rojo (solo la ve el profesional asignado). */
export type LlamadaCaso = {
    id: number;
    destinatario: string;
    destinatario_etiqueta: string;
    telefono: string | null;
    detalle: string;
    autor: string | null;
    creado_at: string;
};

/** Orientación de apoyo generada por la IA (no es un diagnóstico). Solo la ve el profesional asignado. */
export type OrientacionIa = {
    id: number;
    nivel_sugerido: 'verde' | 'amarillo' | 'rojo';
    nivel_sugerido_etiqueta: string;
    sugiere_subir: boolean;
    resumen: string;
    senales: string[];
    estado_revision: 'pendiente' | 'confirmada' | 'descartada';
    estado_revision_etiqueta: string;
    revisada_por: string | null;
    revisada_at: string | null;
    check_in_estado: string | null;
    creado_at: string;
};
