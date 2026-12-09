import { Head, router } from '@inertiajs/react';
import { TurnoFormDialog } from '@/components/turno-form-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatearFecha } from '@/lib/fechas';
import { destroy, index } from '@/routes/panel/turnos';
import type { ProfesionalOpcion, Turno } from '@/types';

/** Tarjeta de un turno: rango de fechas y quiénes lo cubren. */
function TarjetaTurno({
    turno,
    profesionales,
}: {
    turno: Turno;
    profesionales: ProfesionalOpcion[];
}) {
    return (
        <Card className={turno.vigente ? 'border-primary' : undefined}>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    {formatearFecha(turno.inicio)} → {formatearFecha(turno.fin)}
                    {turno.vigente && <Badge>Vigente</Badge>}
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
                {turno.profesionales.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin profesionales asignados.
                    </p>
                ) : (
                    turno.profesionales.map((p) => (
                        <Badge
                            key={`${p.rol}-${p.nombre}`}
                            variant={p.soy_yo ? 'default' : 'secondary'}
                        >
                            {p.nombre} ·{' '}
                            {p.rol === 'titular' ? 'Titular' : 'Respaldo'}
                            {p.soy_yo ? ' (tú)' : ''}
                        </Badge>
                    ))
                )}
            </CardContent>
            {turno.editable && (
                <CardContent className="flex gap-2">
                    <TurnoFormDialog
                        turno={turno}
                        profesionales={profesionales}
                    >
                        <Button variant="outline" size="sm">
                            Editar
                        </Button>
                    </TurnoFormDialog>
                    <Button
                        variant="destructive"
                        size="sm"
                        onClick={() => {
                            if (window.confirm('¿Borrar este turno?')) {
                                router.delete(destroy.url(turno.id), {
                                    preserveScroll: true,
                                });
                            }
                        }}
                    >
                        Borrar
                    </Button>
                </CardContent>
            )}
        </Card>
    );
}

export default function TurnosIndex({
    turnos,
    puede_gestionar,
    profesionales,
}: {
    turnos: Turno[];
    puede_gestionar: boolean;
    profesionales: ProfesionalOpcion[];
}) {
    const vigentes = turnos.filter((t) => t.vigente);
    const proximos = turnos.filter((t) => !t.vigente);

    return (
        <>
            <Head title="Guardia y turnos" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight">
                            Guardia y turnos
                        </h1>
                        {!puede_gestionar && (
                            <p className="text-sm text-muted-foreground">
                                Solo los supervisores pueden planificar turnos.
                            </p>
                        )}
                    </div>
                    {puede_gestionar && (
                        <TurnoFormDialog profesionales={profesionales}>
                            <Button>Nuevo turno</Button>
                        </TurnoFormDialog>
                    )}
                </div>

                <section className="space-y-3">
                    <h2 className="font-medium">De guardia ahora</h2>
                    {vigentes.length === 0 ? (
                        <Card>
                            <CardHeader>
                                <CardDescription>
                                    Nadie tiene un turno vigente en este
                                    momento.
                                </CardDescription>
                            </CardHeader>
                        </Card>
                    ) : (
                        vigentes.map((t) => (
                            <TarjetaTurno
                                key={t.id}
                                turno={t}
                                profesionales={profesionales}
                            />
                        ))
                    )}
                </section>

                <section className="space-y-3">
                    <h2 className="font-medium">Próximos turnos</h2>
                    {proximos.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No hay turnos programados.
                        </p>
                    ) : (
                        proximos.map((t) => (
                            <TarjetaTurno
                                key={t.id}
                                turno={t}
                                profesionales={profesionales}
                            />
                        ))
                    )}
                </section>
            </div>
        </>
    );
}

TurnosIndex.layout = {
    breadcrumbs: [{ title: 'Guardia y turnos', href: index() }],
};
