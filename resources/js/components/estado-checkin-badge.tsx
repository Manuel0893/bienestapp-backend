import {
    COLOR_ESTADO,
    ESTILO_EMERGENCIA,
    ESTILO_ETIQUETA_ESTADO,
    type EstadoCheckIn,
} from '@/lib/estados-checkin';
import { cn } from '@/lib/utils';

/** Estado que la persona marcó en la app, con su color (verde «bien», amarillo «mal»). */
export function EstadoCheckInBadge({
    estado,
    etiqueta,
    className,
}: {
    estado: EstadoCheckIn;
    etiqueta: string;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium',
                ESTILO_ETIQUETA_ESTADO[estado],
                className,
            )}
        >
            <span
                className={cn('size-2.5 rounded-full', COLOR_ESTADO[estado])}
                aria-hidden
            />
            {etiqueta}
        </span>
    );
}

/** Marca en rojo que la persona activó el botón de ayuda (emergencia). */
export function EmergenciaBadge({ className }: { className?: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-semibold',
                ESTILO_EMERGENCIA,
                className,
            )}
        >
            <span
                className="size-2.5 animate-pulse rounded-full bg-red-600"
                aria-hidden
            />
            Emergencia
        </span>
    );
}
