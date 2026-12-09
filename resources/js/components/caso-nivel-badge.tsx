import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { NivelCaso } from '@/types';

/** Indicador de nivel del caso: rojo (urgente) o amarillo (seguimiento). */
export function CasoNivelBadge({
    nivel,
    etiqueta,
    className,
}: {
    nivel: NivelCaso;
    etiqueta: string;
    className?: string;
}) {
    return (
        <Badge
            variant={nivel === 'rojo' ? 'destructive' : 'default'}
            className={cn(
                nivel === 'amarillo' &&
                    'bg-yellow-400 text-yellow-950 dark:bg-yellow-400/90',
                className,
            )}
        >
            {etiqueta}
        </Badge>
    );
}
