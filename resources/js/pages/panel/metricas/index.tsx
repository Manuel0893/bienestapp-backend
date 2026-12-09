import { Head, Link, router } from '@inertiajs/react';
import { Printer, Table2 } from 'lucide-react';
import { useState } from 'react';
import {
    BarrasHorizontales,
    GraficoCasos,
    GraficoLinea,
} from '@/components/metricas-graficos';
import { AyudaMetrica, GuiaDeLetras } from '@/components/glosario-metricas';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatearFecha } from '@/lib/fechas';
import { datos, index } from '@/routes/panel/metricas';
import type { InformePiloto, MetricaPiloto } from '@/types';

type Filtros = { desde: string; hasta: string; invitados: number | null };

function formatearValor(m: MetricaPiloto, minimo: number): string {
    if (m.estado === 'suprimida') {
        return `< ${minimo}`;
    }

    if (m.estado !== 'ok' || m.valor === null) {
        return '—';
    }

    return m.unidad === 'pp'
        ? `${m.valor > 0 ? '+' : ''}${m.valor} pp`
        : `${m.valor}%`;
}

function EstadoMetrica({ m }: { m: MetricaPiloto }) {
    if (m.estado === 'pendiente') {
        return <Badge variant="outline">Pendiente</Badge>;
    }

    if (m.estado === 'suprimida') {
        return <Badge variant="secondary">Oculta</Badge>;
    }

    if (m.cumple === null) {
        return <Badge variant="outline">Sin meta</Badge>;
    }

    return m.cumple ? (
        <Badge className="bg-emerald-600 text-white">En meta</Badge>
    ) : (
        <Badge variant="destructive">Bajo meta</Badge>
    );
}

function TarjetaMetrica({ m, minimo }: { m: MetricaPiloto; minimo: number }) {
    return (
        <Card className="salto-pagina">
            <CardHeader>
                <CardDescription className="flex items-center justify-between gap-2">
                    <span>
                        <strong>{m.id}</strong> · {m.nombre}
                    </span>
                    <EstadoMetrica m={m} />
                </CardDescription>
                <CardTitle className="text-3xl">
                    {formatearValor(m, minimo)}
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-1 text-sm text-muted-foreground">
                <p>Meta: {m.meta}</p>
                <p>{m.nota}</p>
                <AyudaMetrica m={m} />
            </CardContent>
        </Card>
    );
}

type PeriodoPiloto = {
    desde: string;
    hasta: string;
    dias: number;
    configurado: boolean;
};

export default function MetricasIndex({
    informe,
    filtros,
    periodo_piloto,
    generado_at,
}: {
    informe: InformePiloto;
    filtros: Filtros;
    periodo_piloto: PeriodoPiloto;
    generado_at: string;
}) {
    const [desde, setDesde] = useState(filtros.desde);
    const [hasta, setHasta] = useState(filtros.hasta);
    const [invitados, setInvitados] = useState(
        filtros.invitados?.toString() ?? '',
    );
    const { series, minimo_grupo: minimo } = informe;

    function aplicar(e: React.FormEvent) {
        e.preventDefault();
        router.get(
            index.url(),
            { desde, hasta, ...(invitados ? { invitados } : {}) },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title="Métricas del piloto" />
            <div className="space-y-6 p-4">
                {/* Encabezado que solo aparece al imprimir. */}
                <div className="hidden print:block">
                    <h1 className="text-2xl font-semibold">
                        Bienestapp · Informe de métricas del piloto
                    </h1>
                    <p className="text-sm">
                        Período: {informe.periodo.desde} al{' '}
                        {informe.periodo.hasta} · Generado:{' '}
                        {formatearFecha(generado_at)}
                    </p>
                </div>

                <form
                    onSubmit={aplicar}
                    className="flex flex-wrap items-end gap-3 print:hidden"
                >
                    <div className="space-y-1">
                        <Label htmlFor="desde">Desde (semana 1)</Label>
                        <Input
                            id="desde"
                            type="date"
                            value={desde}
                            onChange={(e) => setDesde(e.target.value)}
                            required
                        />
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor="hasta">Hasta</Label>
                        <Input
                            id="hasta"
                            type="date"
                            value={hasta}
                            onChange={(e) => setHasta(e.target.value)}
                            required
                        />
                    </div>
                    <div className="space-y-1">
                        <Label htmlFor="invitados">
                            Funcionarios invitados (U3)
                        </Label>
                        <Input
                            id="invitados"
                            type="number"
                            min={1}
                            value={invitados}
                            onChange={(e) => setInvitados(e.target.value)}
                            className="w-40"
                        />
                    </div>
                    <Button type="submit">Calcular</Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => window.print()}
                    >
                        <Printer /> Imprimir informe
                    </Button>
                    <Button type="button" variant="outline" asChild>
                        <Link
                            href={datos.url({
                                query: {
                                    desde,
                                    hasta,
                                    ...(invitados ? { invitados } : {}),
                                },
                            })}
                        >
                            <Table2 /> Informe de datos
                        </Link>
                    </Button>
                </form>

                <p className="text-sm text-muted-foreground print:hidden">
                    Período del piloto{' '}
                    {periodo_piloto.configurado
                        ? 'configurado'
                        : '(sin fecha de inicio: últimos días)'}
                    : {periodo_piloto.desde} al {periodo_piloto.hasta} (
                    {periodo_piloto.dias} días). Se define con PILOTO_INICIO y
                    PILOTO_DIAS en el servidor.
                </p>

                <details className="rounded-lg border border-border p-3 text-sm print:hidden">
                    <summary className="cursor-pointer font-medium">
                        ¿Qué significan U, R y E?
                    </summary>
                    <div className="mt-3">
                        <GuiaDeLetras />
                    </div>
                </details>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {informe.metricas.map((m) => (
                        <TarjetaMetrica key={m.id} m={m} minimo={minimo} />
                    ))}
                </section>

                <section className="grid gap-6 lg:grid-cols-2">
                    <Card className="salto-pagina">
                        <CardHeader>
                            <CardTitle>Adherencia semanal (U1)</CardTitle>
                            <CardDescription>
                                Check-ins respondidos sobre días laborales.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <GraficoLinea
                                puntos={series.adherencia_semanal}
                                meta={60}
                                etiquetaMeta="Meta 60%"
                                descripcion="Adherencia semanal"
                            />
                        </CardContent>
                    </Card>

                    <Card className="salto-pagina">
                        <CardHeader>
                            <CardTitle>Carga del equipo (R3)</CardTitle>
                            <CardDescription>
                                Casos abiertos sobre el cupo total, por semana.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <GraficoLinea
                                puntos={series.carga_semanal}
                                meta={80}
                                etiquetaMeta="Límite 80%"
                                descripcion="Carga semanal del equipo"
                            />
                        </CardContent>
                    </Card>

                    <Card className="salto-pagina">
                        <CardHeader>
                            <CardTitle>Casos por semana</CardTitle>
                            <CardDescription>
                                Nuevos por nivel y resueltos (marcados verde al
                                cerrar).
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <GraficoCasos semanas={series.casos_semanales} />
                        </CardContent>
                    </Card>

                    <Card className="salto-pagina">
                        <CardHeader>
                            <CardTitle>Cómo se sienten</CardTitle>
                            <CardDescription>
                                Check-ins respondidos por estado.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {series.estados.suprimida ? (
                                <p className="text-sm text-muted-foreground">
                                    Oculto: se basa en menos de {minimo}{' '}
                                    personas.
                                </p>
                            ) : (
                                <BarrasHorizontales
                                    filas={series.estados.filas}
                                    minimo={minimo}
                                />
                            )}
                        </CardContent>
                    </Card>

                    <Card className="salto-pagina lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Derivaciones por destino</CardTitle>
                            <CardDescription>
                                Los destinos con menos de {minimo} derivaciones
                                se muestran como «&lt; {minimo}».
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {series.derivaciones.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Sin derivaciones en el período.
                                </p>
                            ) : (
                                <BarrasHorizontales
                                    filas={series.derivaciones.map((d) => ({
                                        etiqueta: d.destino,
                                        total: d.total,
                                    }))}
                                    clase="bg-sky-500"
                                    minimo={minimo}
                                />
                            )}
                        </CardContent>
                    </Card>
                </section>

                <p className="text-xs text-muted-foreground">
                    Solo totales y proporciones; ningún resultado se muestra
                    para grupos de menos de {minimo} personas. El sistema es
                    pseudónimo, no anónimo (Ley 21.719). Se reportan todos los
                    resultados, también los desfavorables.
                </p>
            </div>
        </>
    );
}

MetricasIndex.layout = {
    breadcrumbs: [{ title: 'Métricas del piloto', href: index() }],
};
