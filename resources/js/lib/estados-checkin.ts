export type EstadoCheckIn =
    | 'bien'
    | 'cansado'
    | 'mal_emocional'
    | 'mal_fisico'
    | 'mal'
    | 'omitido';

/**
 * Color de cada estado de ánimo (mismo código de colores en todo el panel): verde «bien», amarillo «mal».
 * La app ofrece «bien» y «mal»; «cansado», «mal_emocional» y «mal_fisico» solo aparecen en registros anteriores
 * y se muestran en amarillo también. El rojo se reserva para la emergencia (botón de ayuda).
 */
export const COLOR_ESTADO: Record<EstadoCheckIn, string> = {
    bien: 'bg-emerald-500',
    cansado: 'bg-yellow-400',
    mal_emocional: 'bg-yellow-400',
    mal_fisico: 'bg-yellow-400',
    mal: 'bg-yellow-400',
    omitido: 'bg-muted-foreground/40',
};

/** Fondo y borde de la etiqueta de cada estado: los «mal» se destacan en amarillo. */
export const ESTILO_ETIQUETA_ESTADO: Record<EstadoCheckIn, string> = {
    bien: 'border-emerald-500/40 bg-emerald-500/10',
    cansado: 'border-yellow-400 bg-yellow-400/20',
    mal_emocional: 'border-yellow-400 bg-yellow-400/20',
    mal_fisico: 'border-yellow-400 bg-yellow-400/20',
    mal: 'border-yellow-400 bg-yellow-400/20',
    omitido: '',
};

/** Emergencia: la persona activó el botón de ayuda. */
export const ESTILO_EMERGENCIA =
    'border-red-600 bg-red-600/10 text-red-700 dark:text-red-400';
