import { Head, Link } from '@inertiajs/react';
import { Download, LineChart, Printer } from 'lucide-react';
import { GuiaDeLetras } from '@/components/glosario-metricas';
import { Button } from '@/components/ui/button';
import { formatearFecha } from '@/lib/fechas';
import { GLOSARIO } from '@/lib/glosario-metricas';
import { csv, datos, index } from '@/routes/panel/metricas';
import type { InformePiloto, MetricaPiloto } from '@/types';

type Filtros = { desde: string; hasta: string; invitados: number | null };

const ESTADO: Record<MetricaPiloto['estado'], string> = {
    ok: 'Calculada',
    suprimida: 'Oculta',
    pendiente: 'Pendiente',
    sin_datos: 'Sin datos',
};

function celda(valor: number | null, suprimida: boolean, minimo: number) {
    if (suprimida) {
        return `< ${minimo}`;
    }

    return valor === null ? '—' : valor.toLocaleString('es-CL');
}

const th = 'border border-border bg-muted px-2 py-1 text-left font-medium';
const td = 'border border-border px-2 py-1 align-top';
const num = `${td} text-right tabular-nums`;

export default function MetricasDatos({
    informe,
    filtros,
    generado_at,
}: {
    informe: InformePiloto;
    filtros: Filtros;
    generado_at: string;
}) {
    const { series, minimo_grupo: minimo } = informe;
    const consulta = {
        desde: filtros.desde,
        hasta: filtros.hasta,
        ...(filtros.invitados ? { invitados: filtros.invitados } : {}),
    };

    return (
        <>
            <Head title="Informe de datos del piloto" />
            <div className="space-y-6 p-4 text-sm">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">
                            Bienestapp · Informe de datos del piloto
                        </h1>
                        <p className="text-muted-foreground">
                            Período: {informe.periodo.desde} al{' '}
                            {informe.periodo.hasta} · Generado:{' '}
                            {formatearFecha(generado_at)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2 print:hidden">
                        <Button variant="outline" asChild>
                            <Link href={index.url({ query: consulta })}>
                                <LineChart /> Ver gráficos
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={csv.url({ query: consulta })}>
                                <Download /> Descargar CSV
                            </a>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => window.print()}
                        >
                            <Printer /> Imprimir
                        </Button>
                    </div>
                </div>

                <section className="space-y-2">
                    <h2 className="text-base font-semibold">
                        Cómo leer este informe
                    </h2>
                    <GuiaDeLetras />
                </section>

                <section className="space-y-2">
                    <h2 className="text-base font-semibold">1. Indicadores</h2>
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th className={th}>ID</th>
                                    <th className={th}>Indicador</th>
                                    <th className={th}>Fórmula</th>
                                    <th className={th}>Numerador</th>
                                    <th className={th}>Denominador</th>
                                    <th className={th}>Valor</th>
                                    <th className={th}>Meta</th>
                                    <th className={th}>Estado</th>
                                    <th className={th}>Nota</th>
                                </tr>
                            </thead>
                            <tbody>
                                {informe.metricas.map((m) => {
                                    const oculta = m.estado === 'suprimida';
                                    const valor =
                                        m.valor === null ? null : m.valor;

                                    return (
                                        <tr key={m.id}>
                                            <td className={td}>
                                                <strong>{m.id}</strong>
                                            </td>
                                            <td className={td}>{m.nombre}</td>
                                            <td className={td}>{m.formula}</td>
                                            <td className={num}>
                                                {celda(
                                                    m.numerador,
                                                    oculta,
                                                    minimo,
                                                )}
                                            </td>
                                            <td className={num}>
                                                {celda(
                                                    m.denominador,
                                                    oculta,
                                                    minimo,
                                                )}
                                            </td>
                                            <td className={num}>
                                                {celda(valor, oculta, minimo)}
                                                {valor !== null &&
                                                    !oculta &&
                                                    ` ${m.unidad}`}
                                            </td>
                                            <td className={td}>{m.meta}</td>
                                            <td className={td}>
                                                {ESTADO[m.estado]}
                                                {m.cumple !== null &&
                                                    (m.cumple
                                                        ? ' · En meta'
                                                        : ' · Bajo meta')}
                                            </td>
                                            <td className={td}>{m.nota}</td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="salto-pagina space-y-2">
                    <h2 className="text-base font-semibold">
                        2. Datos por semana
                    </h2>
                    <div className="overflow-x-auto">
                        <table className="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th className={th}>Semana</th>
                                    <th className={th}>Inicio (lunes)</th>
                                    <th className={th}>Adherencia (%)</th>
                                    <th className={th}>
                                        Casos amarillos nuevos
                                    </th>
                                    <th className={th}>Casos rojos nuevos</th>
                                    <th className={th}>Casos resueltos</th>
                                    <th className={th}>Carga del equipo (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                {series.tabla_semanal.map((s) => (
                                    <tr key={s.inicio}>
                                        <td className={num}>{s.semana}</td>
                                        <td className={td}>{s.inicio}</td>
                                        <td className={num}>
                                            {s.adherencia ?? '—'}
                                        </td>
                                        <td className={num}>{s.amarillos}</td>
                                        <td className={num}>{s.rojos}</td>
                                        <td className={num}>{s.resueltos}</td>
                                        <td className={num}>
                                            {s.carga ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="grid gap-6 md:grid-cols-2">
                    <div className="salto-pagina space-y-2">
                        <h2 className="text-base font-semibold">
                            3. Check-ins respondidos por estado
                        </h2>
                        <table className="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th className={th}>Estado</th>
                                    <th className={th}>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {series.estados.suprimida ? (
                                    <tr>
                                        <td className={td}>(oculto)</td>
                                        <td className={num}>&lt; {minimo}</td>
                                    </tr>
                                ) : (
                                    series.estados.filas.map((e) => (
                                        <tr key={e.estado}>
                                            <td className={td}>{e.etiqueta}</td>
                                            <td className={num}>{e.total}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="salto-pagina space-y-2">
                        <h2 className="text-base font-semibold">
                            4. Derivaciones por destino
                        </h2>
                        <table className="w-full border-collapse">
                            <thead>
                                <tr>
                                    <th className={th}>Destino</th>
                                    <th className={th}>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                {series.derivaciones.length === 0 ? (
                                    <tr>
                                        <td className={td} colSpan={2}>
                                            Sin derivaciones en el período.
                                        </td>
                                    </tr>
                                ) : (
                                    series.derivaciones.map((d) => (
                                        <tr key={d.destino}>
                                            <td className={td}>{d.destino}</td>
                                            <td className={num}>
                                                {d.suprimido
                                                    ? `< ${minimo}`
                                                    : d.total}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section className="salto-pagina space-y-2">
                    <h2 className="text-base font-semibold">
                        5. Glosario de indicadores
                    </h2>
                    <table className="w-full border-collapse">
                        <thead>
                            <tr>
                                <th className={th}>ID</th>
                                <th className={th}>Qué mide</th>
                                <th className={th}>Para qué sirve</th>
                                <th className={th}>Referencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            {informe.metricas.map((m) => (
                                <tr key={m.id}>
                                    <td className={td}>
                                        <strong>{m.id}</strong>
                                    </td>
                                    <td className={td}>
                                        {GLOSARIO[m.id]?.queMide ?? m.nombre}
                                    </td>
                                    <td className={td}>
                                        {GLOSARIO[m.id]?.paraQue ?? '—'}
                                    </td>
                                    <td className={td}>
                                        {GLOSARIO[m.id]?.referencia ?? '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </section>

                <p className="text-xs text-muted-foreground">
                    Solo totales y proporciones; ningún resultado se muestra
                    para grupos de menos de {minimo} personas y no hay filas por
                    persona. El sistema es pseudónimo, no anónimo (Ley 21.719).
                    Se reportan todos los resultados, también los desfavorables.
                </p>
            </div>
        </>
    );
}

MetricasDatos.layout = {
    breadcrumbs: [
        { title: 'Métricas del piloto', href: index() },
        { title: 'Informe de datos', href: datos() },
    ],
};
