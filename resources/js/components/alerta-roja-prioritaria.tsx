import { Link } from '@inertiajs/react';
import { animate } from 'animejs';
import { Siren, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { usePulsoRojo } from '@/components/pulso-rojo';
import { Button } from '@/components/ui/button';
import { usePrefersReducedMotion } from '@/hooks/use-prefers-reduced-motion';
import { hace } from '@/lib/fechas';
import { index, show } from '@/routes/panel/casos';
import type { CasoPorAtender } from '@/types';

/**
 * Aviso emergente y prioritario: casos ROJOS sin asignar. Aparece flotando abajo a la derecha con
 * una entrada animada y un borde que late. Se puede descartar, pero vuelve a aparecer si llega un
 * caso rojo nuevo (cambia la lista). Los casos amarillos no lo activan: tienen su propio monitoreo.
 */
export function AlertaRojaPrioritaria({ casos }: { casos: CasoPorAtender[] }) {
    const rojos = casos.filter((caso) => caso.nivel === 'rojo');
    // Firma de la lista: si cambia (llega o se toma un caso), el aviso descartado reaparece.
    const firma = rojos.map((caso) => caso.id).join(',');
    const [descartada, setDescartada] = useState<string | null>(null);
    const contenedor = useRef<HTMLDivElement>(null);
    const reducido = usePrefersReducedMotion();
    const visible = rojos.length > 0 && descartada !== firma;

    usePulsoRojo(contenedor, visible);

    // Entrada: sube y aparece con un pequeño rebote. Solo cuando pasa a ser visible.
    useEffect(() => {
        const elemento = contenedor.current;

        if (!visible || reducido || elemento === null) {
            return;
        }

        const animacion = animate(elemento, {
            translateY: [28, 0],
            opacity: [0, 1],
            scale: [0.96, 1],
            duration: 520,
            ease: 'outBack',
        });

        return () => {
            animacion.pause();
        };
    }, [visible, reducido, firma]);

    if (!visible) {
        return null;
    }

    const criticos = rojos.filter((caso) => caso.espera_critica).length;

    return (
        <div
            ref={contenedor}
            role="alert"
            aria-live="assertive"
            className="fixed right-4 bottom-4 z-50 w-[min(24rem,calc(100vw-2rem))] rounded-xl border-2 border-destructive bg-background p-4 shadow-xl"
        >
            <div className="flex items-start gap-3">
                <Siren className="mt-0.5 size-5 shrink-0 text-destructive" />
                <div className="min-w-0 flex-1 space-y-2">
                    <p className="font-semibold text-destructive">
                        {rojos.length === 1
                            ? '1 caso rojo sin atender'
                            : `${rojos.length} casos rojos sin atender`}
                    </p>
                    {criticos > 0 && (
                        <p className="text-xs text-muted-foreground">
                            {criticos} llevan esperando más de lo tolerable.
                        </p>
                    )}
                    <ul className="space-y-1 text-sm">
                        {rojos.slice(0, 3).map((caso) => (
                            <li key={caso.id}>
                                <Link
                                    href={show(caso.id)}
                                    className="flex justify-between gap-2 rounded px-1 py-0.5 hover:bg-muted"
                                >
                                    <span className="truncate font-medium">
                                        {caso.alias}
                                        {caso.comuna ? ` · ${caso.comuna}` : ''}
                                    </span>
                                    <span className="shrink-0 text-xs text-muted-foreground">
                                        {hace(caso.creado_at)}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <Button asChild size="sm" variant="destructive">
                        <Link
                            href={index({
                                query: {
                                    nivel: 'rojo',
                                    asignacion: 'sin_asignar',
                                },
                            })}
                        >
                            Ir a atenderlos
                        </Link>
                    </Button>
                </div>
                <button
                    type="button"
                    aria-label="Cerrar aviso"
                    className="rounded p-1 text-muted-foreground hover:bg-muted"
                    onClick={() => setDescartada(firma)}
                >
                    <X className="size-4" />
                </button>
            </div>
        </div>
    );
}
