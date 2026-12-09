import { Badge } from '@/components/ui/badge';
import type { EstadoCaso } from '@/types';

/** Estado del caso: los nuevos destacan; los cerrados se ven apagados. */
export function CasoEstadoBadge({
    estado,
    etiqueta,
}: {
    estado: EstadoCaso;
    etiqueta: string;
}) {
    return (
        <Badge
            variant={
                estado === 'nuevo'
                    ? 'default'
                    : estado === 'cerrado'
                      ? 'secondary'
                      : 'outline'
            }
        >
            {etiqueta}
        </Badge>
    );
}
