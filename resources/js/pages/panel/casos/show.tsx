import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { CasoAcciones } from '@/components/caso-acciones';
import { CasoEstadoBadge } from '@/components/caso-estado-badge';
import { CasoIdentidadEmergencia } from '@/components/caso-identidad-emergencia';
import { CasoLlamadas } from '@/components/caso-llamadas';
import { CasoNivelBadge } from '@/components/caso-nivel-badge';
import { CasoNotaForm } from '@/components/caso-nota-form';
import { CasoOrientacionIa } from '@/components/caso-orientacion-ia';
import {
    CasoRegistroSemanal,
    type RegistroSemanal,
} from '@/components/caso-registro-semanal';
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
import { index } from '@/routes/panel/casos';
import type {
    Candidato,
    Caso,
    CasoEvento,
    Destino,
    DestinatarioLlamada,
    Emergencia,
    LlamadaCaso,
    NotaClinica,
    OrientacionIa,
} from '@/types';

type Props = {
    caso: Caso;
    rubro: string | null;
    organizacion: string | null;
    cargo: string | null;
    registro_semanal: RegistroSemanal;
    eventos: CasoEvento[];
    notas: NotaClinica[];
    destinos: Destino[];
    candidatos: Candidato[];
    ayuda_horas: number[];
    llamadas: LlamadaCaso[];
    orientaciones: OrientacionIa[];
    destinatarios_llamada: DestinatarioLlamada[];
    emergencia: Emergencia;
};

/** Fila "etiqueta: valor" de la tarjeta de datos. */
function Dato({
    etiqueta,
    children,
}: {
    etiqueta: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex justify-between gap-4 py-2 text-sm">
            <dt className="text-muted-foreground">{etiqueta}</dt>
            <dd className="text-right font-medium">{children}</dd>
        </div>
    );
}

export default function CasoShow({
    caso,
    rubro,
    organizacion,
    cargo,
    registro_semanal,
    eventos,
    notas,
    destinos,
    candidatos,
    ayuda_horas,
    llamadas,
    orientaciones,
    destinatarios_llamada,
    emergencia,
}: Props) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title={`Caso de ${caso.alias}`} />

            <div className="space-y-6 p-4">
                {auth.esAdministrador && (
                    <p className="rounded-md border border-amber-500/40 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                        Estás viendo este caso con un acceso excepcional de solo
                        lectura. Queda registrado en la auditoría.
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <Button
                            asChild
                            variant="ghost"
                            size="icon"
                            aria-label="Volver a la bandeja"
                        >
                            <Link href={index()}>
                                <ArrowLeft />
                            </Link>
                        </Button>
                        <h1 className="text-xl font-semibold tracking-tight">
                            Caso de {caso.alias}
                        </h1>
                        <CasoNivelBadge
                            nivel={caso.nivel}
                            etiqueta={caso.nivel_etiqueta}
                        />
                        <CasoEstadoBadge
                            estado={caso.estado}
                            etiqueta={caso.estado_etiqueta}
                        />
                        {caso.cuenta_eliminada && (
                            <Badge variant="outline">Cuenta eliminada</Badge>
                        )}
                    </div>
                </div>

                <CasoAcciones
                    caso={caso}
                    destinos={destinos}
                    candidatos={candidatos}
                    ayudaHoras={ayuda_horas}
                />

                {(destinatarios_llamada.length > 0 || llamadas.length > 0) && (
                    <CasoLlamadas
                        casoId={caso.id}
                        destinatarios={destinatarios_llamada}
                        llamadas={llamadas}
                    />
                )}

                {orientaciones.length > 0 && (
                    <CasoOrientacionIa
                        orientaciones={orientaciones}
                        puedeRevisar={caso.puede_gestionar}
                    />
                )}

                <CasoIdentidadEmergencia
                    casoId={caso.id}
                    emergencia={emergencia}
                />

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos del caso</CardTitle>
                            <CardDescription>
                                El usuario se identifica solo por su alias.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="divide-y divide-border">
                                <Dato etiqueta="Comuna">
                                    {caso.comuna ?? '—'}
                                </Dato>
                                <Dato etiqueta="Rubro">{rubro ?? '—'}</Dato>
                                <Dato etiqueta="Organización">
                                    {organizacion ?? '—'}
                                </Dato>
                                <Dato etiqueta="Cargo">{cargo ?? '—'}</Dato>
                                <Dato etiqueta="Profesional">
                                    {caso.profesional ?? 'Sin asignar'}
                                </Dato>
                                <Dato etiqueta="Abierto">
                                    {formatearFecha(caso.creado_at)}
                                </Dato>
                                {caso.cerrado_at && (
                                    <Dato etiqueta="Cerrado">
                                        {formatearFecha(caso.cerrado_at)}
                                    </Dato>
                                )}
                            </dl>

                            {caso.motivos && caso.motivos.length > 0 && (
                                <div className="mt-4 space-y-2">
                                    <p className="text-sm text-muted-foreground">
                                        Motivos
                                    </p>
                                    <ul className="list-inside list-disc text-sm">
                                        {caso.motivos.map((motivo) => (
                                            <li key={motivo}>{motivo}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <div className="space-y-6 lg:col-span-2">
                        <CasoRegistroSemanal registro={registro_semanal} />

                        <Card>
                            <CardHeader>
                                <CardTitle>Línea de tiempo</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ol className="space-y-4 border-l border-border pl-5">
                                    {eventos.map((evento) => (
                                        <li
                                            key={evento.id}
                                            className="relative"
                                        >
                                            <span className="absolute top-1.5 -left-[25px] size-2.5 rounded-full bg-primary" />
                                            <p className="text-sm font-medium">
                                                {evento.tipo_etiqueta}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {evento.autor} ·{' '}
                                                {formatearFecha(
                                                    evento.creado_at,
                                                )}
                                            </p>
                                            {evento.destino && (
                                                <p className="text-sm">
                                                    Destino: {evento.destino}
                                                </p>
                                            )}
                                            {evento.detalle && (
                                                <p className="text-sm text-muted-foreground">
                                                    {evento.detalle}
                                                </p>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            </CardContent>
                        </Card>

                        {/* El servidor solo envía notas al profesional asignado. */}
                        {(caso.puede_gestionar || notas.length > 0) && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Notas de acompañamiento
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    {caso.puede_gestionar && (
                                        <CasoNotaForm casoId={caso.id} />
                                    )}
                                    {notas.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Aún no hay notas.
                                        </p>
                                    )}
                                    {notas.map((nota) => (
                                        <div
                                            key={nota.id}
                                            className="rounded-lg border p-3"
                                        >
                                            <p className="text-sm whitespace-pre-wrap">
                                                {nota.contenido}
                                            </p>
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                {nota.autor} ·{' '}
                                                {formatearFecha(nota.creado_at)}
                                            </p>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

CasoShow.layout = {
    breadcrumbs: [
        {
            title: 'Casos',
            href: index(),
        },
    ],
};
