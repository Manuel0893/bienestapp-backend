import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { duracion } from '@/lib/fechas';
import type { EstadisticasPanel } from '@/types';

/** Esqueleto que se ve mientras llegan las estadísticas diferidas. */
export function EstadisticasEsqueleto() {
    return (
        <div className="space-y-6">
            <div className="grid gap-4 md:grid-cols-3">
                {[0, 1, 2].map((i) => (
                    <Skeleton key={i} className="h-28" />
                ))}
            </div>
            <Skeleton className="h-64" />
        </div>
    );
}

/** Cifra con título y nota, como las del resumen. */
function Dato({
    titulo,
    valor,
    nota,
}: {
    titulo: string;
    valor: string | number;
    nota: string;
}) {
    return (
        <Card>
            <CardHeader>
                <CardDescription>{titulo}</CardDescription>
                <CardTitle className="text-3xl">{valor}</CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-sm text-muted-foreground">{nota}</p>
            </CardContent>
        </Card>
    );
}

/** Estadísticas globales de los casos. Solo para supervisores; son cifras agregadas, sin personas. */
export function DashboardEstadisticas({ datos }: { datos: EstadisticasPanel }) {
    const maximoSemana = Math.max(
        1,
        ...datos.semanas.map((s) => s.amarillo + s.rojo),
    );
    const maximoDestino = Math.max(
        1,
        ...datos.derivaciones.map((d) => d.total),
    );

    return (
        <div className="space-y-6">
            <div className="grid gap-4 md:grid-cols-3">
                <Dato
                    titulo={`Casos nuevos (${datos.dias} días)`}
                    valor={datos.nuevos}
                    nota={`${datos.cerrados} cerrados en el mismo período`}
                />
                <Dato
                    titulo="Primer contacto, casos rojos"
                    valor={duracion(datos.primer_contacto_minutos.rojo)}
                    nota="Promedio entre que se abre el caso y alguien lo toma"
                />
                <Dato
                    titulo="Primer contacto, casos amarillos"
                    valor={duracion(datos.primer_contacto_minutos.amarillo)}
                    nota="Promedio entre que se abre el caso y alguien lo toma"
                />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Casos nuevos por semana</CardTitle>
                        <CardDescription>
                            Últimas {datos.semanas.length} semanas, por nivel.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div
                            className="flex h-44 items-end gap-2"
                            role="img"
                            aria-label="Gráfico de casos nuevos por semana"
                        >
                            {datos.semanas.map((semana) => {
                                const total = semana.amarillo + semana.rojo;

                                return (
                                    <div
                                        key={semana.inicio}
                                        className="flex h-full flex-1 flex-col items-center justify-end gap-1"
                                    >
                                        <span className="text-xs text-muted-foreground">
                                            {total}
                                        </span>
                                        <div
                                            className="flex w-full flex-col justify-end overflow-hidden rounded-t"
                                            style={{
                                                height: `${(total / maximoSemana) * 85}%`,
                                            }}
                                            title={`${semana.rojo} rojos, ${semana.amarillo} amarillos`}
                                        >
                                            <div
                                                className="bg-destructive"
                                                style={{
                                                    flexGrow: semana.rojo,
                                                }}
                                            />
                                            <div
                                                className="bg-yellow-400"
                                                style={{
                                                    flexGrow: semana.amarillo,
                                                }}
                                            />
                                        </div>
                                        <span className="text-[10px] text-muted-foreground">
                                            {semana.inicio.slice(8, 10)}/
                                            {semana.inicio.slice(5, 7)}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                        <div className="mt-3 flex gap-4 text-xs text-muted-foreground">
                            <span className="flex items-center gap-1">
                                <span className="size-2 rounded-sm bg-destructive" />
                                Rojo
                            </span>
                            <span className="flex items-center gap-1">
                                <span className="size-2 rounded-sm bg-yellow-400" />
                                Amarillo
                            </span>
                            <span>Semanas desde el lunes indicado</span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Derivaciones por destino</CardTitle>
                        <CardDescription>
                            Últimos {datos.dias} días.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {datos.derivaciones.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No hubo derivaciones en el período.
                            </p>
                        )}
                        {datos.derivaciones.map((d) => (
                            <div key={d.destino} className="space-y-1">
                                <div className="flex justify-between gap-3 text-sm">
                                    <span>{d.destino}</span>
                                    <span className="text-muted-foreground">
                                        {d.total}
                                    </span>
                                </div>
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary"
                                        style={{
                                            width: `${(d.total / maximoDestino) * 100}%`,
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}
