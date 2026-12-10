import { Deferred, Head, Link, usePoll } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AccesoExcepcionalCard } from '@/components/acceso-excepcional-card';
import type { AccesoExcepcional } from '@/components/acceso-excepcional-card';
import { AlertaRojaPrioritaria } from '@/components/alerta-roja-prioritaria';
import { CasoNivelBadge } from '@/components/caso-nivel-badge';
import { NumeroAnimado } from '@/components/numero-animado';
import { PulsoRojo } from '@/components/pulso-rojo';
import {
    DashboardEquipo,
    EquipoEsqueleto,
} from '@/components/dashboard-equipo';
import {
    DashboardEstadisticas,
    EstadisticasEsqueleto,
} from '@/components/dashboard-estadisticas';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { hace } from '@/lib/fechas';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/panel/casos';
import type {
    Caso,
    CasoPorAtender,
    CasoSinActividad,
    EstadisticasPanel,
    FilaEquipo,
    ResumenPanel,
} from '@/types';

type Props = {
    resumen: ResumenPanel | null;
    por_atender?: CasoPorAtender[];
    mis_casos?: Caso[];
    requieren_accion?: CasoSinActividad[];
    es_supervisor: boolean;
    /** Cuenta de administración: gestiona cuentas y catálogos, sin acceso a casos. */
    es_administrador?: boolean;
    /** Solo para administradores: estado del acceso excepcional a casos. */
    acceso_excepcional?: AccesoExcepcional | null;
    /** Diferidas: solo existen para supervisores y llegan después de la página. */
    equipo?: FilaEquipo[];
    estadisticas?: EstadisticasPanel;
};

/** Tarjeta con una cifra grande y una nota debajo. */
function Cifra({
    titulo,
    valor,
    nota,
}: {
    titulo: string;
    valor: ReactNode;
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

/** Lista corta de casos con enlace al detalle. */
function ListaCasos<T extends Caso>({
    casos,
    vacio,
    derecha,
}: {
    casos: T[];
    vacio: string;
    /** Texto de la derecha de cada fila (p. ej. cuánto lleva esperando). */
    derecha: (caso: T) => ReactNode;
}) {
    if (casos.length === 0) {
        return <p className="text-sm text-muted-foreground">{vacio}</p>;
    }

    return (
        <ul className="divide-y divide-border">
            {casos.map((caso) => (
                <li key={caso.id} className="py-1">
                    <PulsoRojo
                        activo={caso.nivel === 'rojo'}
                        className={cn(
                            'rounded-md',
                            // Rojo: borde que late. Amarillo: fila normal, sin alarma.
                            caso.nivel === 'rojo' &&
                                'border border-destructive/70',
                        )}
                    >
                        <Link
                            href={show(caso.id)}
                            className="flex items-center justify-between gap-3 rounded-md px-2 py-2 text-sm hover:bg-muted/50"
                        >
                            <span className="flex items-center gap-2">
                                <CasoNivelBadge
                                    nivel={caso.nivel}
                                    etiqueta={caso.nivel_etiqueta}
                                />
                                <span className="font-medium">
                                    {caso.alias}
                                </span>
                                <span className="text-muted-foreground">
                                    {caso.comuna ?? ''}
                                </span>
                            </span>
                            {derecha(caso)}
                        </Link>
                    </PulsoRojo>
                </li>
            ))}
        </ul>
    );
}

export default function Dashboard({
    resumen,
    por_atender = [],
    mis_casos = [],
    requieren_accion = [],
    es_supervisor,
    es_administrador = false,
    acceso_excepcional = null,
    equipo,
    estadisticas,
}: Props) {
    // Refresca las cifras y listas cada 30 s (solo esas props, sin recargar toda la página).
    // Sin ficha profesional no hay nada que refrescar.
    usePoll(
        30000,
        {
            only: [
                'resumen',
                'por_atender',
                'mis_casos',
                'requieren_accion',
                ...(es_supervisor ? ['equipo'] : []),
            ],
        },
        { autoStart: resumen !== null },
    );

    return (
        <>
            <Head title="Dashboard" />

            {/* Aviso emergente: solo casos ROJOS sin atender (los amarillos no lo activan). */}
            {resumen !== null && <AlertaRojaPrioritaria casos={por_atender} />}

            <div className="space-y-6 p-4">
                {resumen === null ? (
                    <>
                        <Card>
                            <CardHeader>
                                <CardTitle>Bienvenido/a</CardTitle>
                                <CardDescription>
                                    {es_administrador
                                        ? 'Tu cuenta es de administración: gestiona cuentas y catálogos, y no tiene acceso a los casos ni a datos clínicos.'
                                        : 'Tu cuenta no tiene ficha profesional, por lo que no atiendes casos.'}
                                </CardDescription>
                            </CardHeader>
                        </Card>
                        {es_administrador && acceso_excepcional && (
                            <AccesoExcepcionalCard
                                acceso={acceso_excepcional}
                            />
                        )}
                    </>
                ) : (
                    <>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Cifra
                                titulo="Sin asignar"
                                valor={
                                    <NumeroAnimado
                                        valor={resumen.sin_asignar.total}
                                    />
                                }
                                nota={`${resumen.sin_asignar.rojos} en rojo · ${resumen.sin_asignar.criticos} esperando más de lo tolerable`}
                            />
                            <Cifra
                                titulo="Mis casos abiertos"
                                valor={
                                    <>
                                        <NumeroAnimado
                                            valor={resumen.mis_casos.total}
                                        />{' '}
                                        / {resumen.mis_casos.limite}
                                    </>
                                }
                                nota={
                                    resumen.mis_casos.con_cupo
                                        ? `${resumen.mis_casos.rojos} en rojo · tienes cupo · ${resumen.mis_casos.requieren_accion} piden acción`
                                        : `${resumen.mis_casos.rojos} en rojo · alcanzaste tu límite · ${resumen.mis_casos.requieren_accion} piden acción`
                                }
                            />
                            <Card>
                                <CardHeader>
                                    <CardDescription>
                                        De guardia ahora
                                    </CardDescription>
                                    <CardTitle className="text-xl">
                                        {resumen.guardia.mi_rol
                                            ? `Tú (${resumen.guardia.mi_rol})`
                                            : 'No estás de guardia'}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="flex flex-wrap gap-2">
                                    {resumen.guardia.profesionales.length ===
                                    0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            Nadie tiene turno vigente.
                                        </p>
                                    ) : (
                                        resumen.guardia.profesionales.map(
                                            (p) => (
                                                <Badge
                                                    key={`${p.rol}-${p.nombre}`}
                                                    variant={
                                                        p.soy_yo
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {p.nombre} · {p.rol}
                                                </Badge>
                                            ),
                                        )
                                    )}
                                </CardContent>
                            </Card>
                        </div>

                        {requieren_accion.length > 0 && (
                            <Card className="border-yellow-500/60">
                                <CardHeader>
                                    <CardTitle>Piden tu atención</CardTitle>
                                    <CardDescription>
                                        Casos tuyos sin actividad hace varios
                                        días: escribe una nota, avanza el
                                        seguimiento o ciérralos.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <ListaCasos
                                        casos={requieren_accion}
                                        vacio=""
                                        derecha={(caso) => (
                                            <span className="text-xs text-muted-foreground">
                                                Sin actividad{' '}
                                                {hace(caso.ultima_actividad_at)}
                                            </span>
                                        )}
                                    />
                                </CardContent>
                            </Card>
                        )}

                        <div className="grid gap-6 lg:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle>Por atender</CardTitle>
                                    <CardDescription>
                                        Casos sin asignar: rojos primero, luego
                                        los más antiguos.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    <ListaCasos
                                        casos={por_atender}
                                        vacio="No hay casos esperando."
                                        derecha={(caso) => (
                                            <span
                                                className={cn(
                                                    'text-xs text-muted-foreground',
                                                    caso.espera_critica &&
                                                        'font-semibold text-destructive',
                                                )}
                                            >
                                                {caso.espera_critica &&
                                                    'Urgente · '}
                                                {hace(caso.creado_at)}
                                            </span>
                                        )}
                                    />
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={index({
                                                query: {
                                                    asignacion: 'sin_asignar',
                                                },
                                            })}
                                        >
                                            Ver todos
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>Mis casos</CardTitle>
                                    <CardDescription>
                                        Los que tienes abiertos ahora.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-3">
                                    <ListaCasos
                                        casos={mis_casos}
                                        vacio="No tienes casos abiertos."
                                        derecha={(caso) => (
                                            <span className="text-xs text-muted-foreground">
                                                Abierto {hace(caso.creado_at)}
                                            </span>
                                        )}
                                    />
                                    <Button asChild variant="outline" size="sm">
                                        <Link
                                            href={index({
                                                query: { asignacion: 'mios' },
                                            })}
                                        >
                                            Ver todos
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        </div>

                        {es_supervisor && (
                            <section className="space-y-4">
                                <h2 className="text-lg font-semibold tracking-tight">
                                    Vista de supervisor
                                </h2>
                                <Deferred
                                    data="equipo"
                                    fallback={<EquipoEsqueleto />}
                                >
                                    <DashboardEquipo equipo={equipo ?? []} />
                                </Deferred>
                                <Deferred
                                    data="estadisticas"
                                    fallback={<EstadisticasEsqueleto />}
                                >
                                    {estadisticas && (
                                        <DashboardEstadisticas
                                            datos={estadisticas}
                                        />
                                    )}
                                </Deferred>
                            </section>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
