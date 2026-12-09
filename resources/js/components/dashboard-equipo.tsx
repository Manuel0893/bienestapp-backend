import { animate } from 'animejs';
import { TriangleAlert } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { usePrefersReducedMotion } from '@/hooks/use-prefers-reduced-motion';
import { cn } from '@/lib/utils';
import type { FilaEquipo } from '@/types';

/** Esqueleto que se ve mientras llegan los datos diferidos del equipo. */
export function EquipoEsqueleto() {
    return (
        <Card>
            <CardHeader>
                <Skeleton className="h-5 w-32" />
                <Skeleton className="h-4 w-64" />
            </CardHeader>
            <CardContent className="space-y-4">
                {[0, 1, 2].map((i) => (
                    <Skeleton key={i} className="h-9 w-full" />
                ))}
            </CardContent>
        </Card>
    );
}

/** Barra de carga que crece hasta su porcentaje (monitoreo: sobria, sin destellos). */
function BarraCarga({
    porcentaje,
    lleno,
}: {
    porcentaje: number;
    lleno: boolean;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const reducido = usePrefersReducedMotion();

    useEffect(() => {
        const elemento = ref.current;

        if (elemento === null) {
            return;
        }

        if (reducido) {
            elemento.style.width = `${porcentaje}%`;

            return;
        }

        const animacion = animate(elemento, {
            width: `${porcentaje}%`,
            duration: 800,
            ease: 'outCubic',
        });

        return () => {
            animacion.pause();
        };
    }, [porcentaje, reducido]);

    return (
        <div
            ref={ref}
            className={cn(
                'h-full rounded-full',
                lleno ? 'bg-destructive' : 'bg-primary',
            )}
            style={{ width: 0 }}
        />
    );
}

/** Carga de cada profesional frente a su límite de casos. Solo para supervisores. */
export function DashboardEquipo({ equipo }: { equipo: FilaEquipo[] }) {
    const sinCupoDeGuardia = equipo.filter(
        (p) => p.en_guardia !== null && p.abiertos >= p.limite,
    );

    return (
        <Card>
            <CardHeader>
                <CardTitle>Equipo</CardTitle>
                <CardDescription>
                    Casos abiertos de cada profesional frente a su límite.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {sinCupoDeGuardia.length > 0 && (
                    <div
                        role="alert"
                        className="flex items-start gap-2 rounded-lg border border-destructive/50 p-3 text-sm"
                    >
                        <TriangleAlert className="mt-0.5 size-4 shrink-0 text-destructive" />
                        <span>
                            De guardia y sin cupo:{' '}
                            <strong>
                                {sinCupoDeGuardia
                                    .map((p) => p.nombre)
                                    .join(', ')}
                            </strong>
                            . No podrán tomar casos nuevos.
                        </span>
                    </div>
                )}

                {equipo.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No hay profesionales registrados.
                    </p>
                )}

                {equipo.map((p) => {
                    const lleno = p.abiertos >= p.limite;
                    const porcentaje =
                        p.limite > 0
                            ? Math.min(100, (p.abiertos / p.limite) * 100)
                            : 0;

                    return (
                        <div key={p.nombre} className="space-y-1.5">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span className="flex items-center gap-2 font-medium">
                                    {p.nombre}
                                    {p.en_guardia && (
                                        <Badge variant="secondary">
                                            Guardia · {p.en_guardia}
                                        </Badge>
                                    )}
                                </span>
                                <span className="text-muted-foreground">
                                    {p.abiertos} / {p.limite}
                                    {p.rojos > 0 && ` · ${p.rojos} en rojo`}
                                </span>
                            </div>
                            <div
                                role="progressbar"
                                aria-valuenow={p.abiertos}
                                aria-valuemax={p.limite}
                                aria-label={`Carga de ${p.nombre}`}
                                className="h-2 overflow-hidden rounded-full bg-muted"
                            >
                                <BarraCarga
                                    porcentaje={porcentaje}
                                    lleno={lleno}
                                />
                            </div>
                        </div>
                    );
                })}
            </CardContent>
        </Card>
    );
}
