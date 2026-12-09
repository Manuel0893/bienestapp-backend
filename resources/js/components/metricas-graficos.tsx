import type { InformePiloto } from '@/types';

type Punto = { inicio: string; valor: number | null };

/** "2026-12-01" → "01 dic". Se parsea a mano para evitar corrimientos por zona horaria. */
function etiquetaSemana(iso: string): string {
    const [anio, mes, dia] = iso.split('-').map(Number);

    return new Date(anio, mes - 1, dia).toLocaleDateString('es-CL', {
        day: '2-digit',
        month: 'short',
    });
}

/** Línea de porcentaje por semana, con una línea punteada para la meta. */
export function GraficoLinea({
    puntos,
    meta,
    etiquetaMeta,
    descripcion,
}: {
    puntos: Punto[];
    meta: number;
    etiquetaMeta: string;
    descripcion: string;
}) {
    const ancho = 480;
    const alto = 200;
    const margen = { arriba: 12, derecha: 12, abajo: 28, izquierda: 34 };
    const w = ancho - margen.izquierda - margen.derecha;
    const h = alto - margen.arriba - margen.abajo;
    const x = (i: number) =>
        margen.izquierda +
        (puntos.length <= 1 ? w / 2 : (i / (puntos.length - 1)) * w);
    const y = (v: number) => margen.arriba + h - (Math.min(v, 100) / 100) * h;
    const conDatos = puntos
        .map((p, i) => ({ ...p, i }))
        .filter((p) => p.valor !== null);
    const trazo = conDatos
        .map(
            (p, k) => `${k === 0 ? 'M' : 'L'}${x(p.i)},${y(p.valor as number)}`,
        )
        .join(' ');

    if (conDatos.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Sin datos en el período.
            </p>
        );
    }

    return (
        <svg
            viewBox={`0 0 ${ancho} ${alto}`}
            className="w-full"
            role="img"
            aria-label={descripcion}
        >
            {[0, 50, 100].map((v) => (
                <g key={v}>
                    <line
                        x1={margen.izquierda}
                        x2={ancho - margen.derecha}
                        y1={y(v)}
                        y2={y(v)}
                        className="stroke-border"
                    />
                    <text
                        x={margen.izquierda - 6}
                        y={y(v) + 4}
                        textAnchor="end"
                        className="fill-muted-foreground text-[10px]"
                    >
                        {v}%
                    </text>
                </g>
            ))}
            <line
                x1={margen.izquierda}
                x2={ancho - margen.derecha}
                y1={y(meta)}
                y2={y(meta)}
                strokeDasharray="5 4"
                className="stroke-emerald-600"
            />
            <text
                x={ancho - margen.derecha}
                y={y(meta) - 4}
                textAnchor="end"
                className="fill-emerald-700 text-[10px]"
            >
                {etiquetaMeta}
            </text>
            <path
                d={trazo}
                fill="none"
                strokeWidth={2.5}
                className="stroke-primary"
            />
            {conDatos.map((p) => (
                <circle
                    key={p.inicio}
                    cx={x(p.i)}
                    cy={y(p.valor as number)}
                    r={3.5}
                    className="fill-primary"
                >
                    <title>{`Semana del ${etiquetaSemana(p.inicio)}: ${p.valor}%`}</title>
                </circle>
            ))}
            {puntos.map((p, i) =>
                i % Math.ceil(puntos.length / 6) === 0 ? (
                    <text
                        key={p.inicio}
                        x={x(i)}
                        y={alto - 8}
                        textAnchor="middle"
                        className="fill-muted-foreground text-[10px]"
                    >
                        {etiquetaSemana(p.inicio)}
                    </text>
                ) : null,
            )}
        </svg>
    );
}

/** Barras apiladas de casos nuevos por semana (rojo/amarillo) con los resueltos en verde al lado. */
export function GraficoCasos({
    semanas,
}: {
    semanas: InformePiloto['series']['casos_semanales'];
}) {
    const maximo = Math.max(
        1,
        ...semanas.flatMap((s) => [s.rojo + s.amarillo, s.resueltos]),
    );

    if (semanas.every((s) => s.rojo + s.amarillo + s.resueltos === 0)) {
        return (
            <p className="text-sm text-muted-foreground">
                Sin casos en el período.
            </p>
        );
    }

    return (
        <div>
            <div
                className="flex h-44 items-end gap-2"
                role="img"
                aria-label="Casos nuevos y resueltos por semana"
            >
                {semanas.map((s) => (
                    <div
                        key={s.inicio}
                        className="flex h-full flex-1 items-end justify-center gap-0.5"
                    >
                        <div
                            className="flex w-1/2 flex-col justify-end overflow-hidden rounded-t"
                            style={{
                                height: `${((s.rojo + s.amarillo) / maximo) * 100}%`,
                            }}
                            title={`Semana del ${etiquetaSemana(s.inicio)}: ${s.rojo} rojos, ${s.amarillo} amarillos`}
                        >
                            <div
                                className="bg-destructive"
                                style={{ flexGrow: s.rojo }}
                            />
                            <div
                                className="bg-yellow-400"
                                style={{ flexGrow: s.amarillo }}
                            />
                        </div>
                        <div
                            className="w-1/2 rounded-t bg-emerald-500"
                            style={{
                                height: `${(s.resueltos / maximo) * 100}%`,
                            }}
                            title={`Semana del ${etiquetaSemana(s.inicio)}: ${s.resueltos} resueltos`}
                        />
                    </div>
                ))}
            </div>
            <div className="mt-1 flex gap-2">
                {semanas.map((s, i) => (
                    <span
                        key={s.inicio}
                        className="flex-1 text-center text-[10px] text-muted-foreground"
                    >
                        {i % Math.ceil(semanas.length / 6) === 0
                            ? etiquetaSemana(s.inicio)
                            : ''}
                    </span>
                ))}
            </div>
            <Leyenda
                items={[
                    ['bg-destructive', 'Rojos'],
                    ['bg-yellow-400', 'Amarillos'],
                    ['bg-emerald-500', 'Resueltos (verde)'],
                ]}
            />
        </div>
    );
}

export function Leyenda({ items }: { items: [string, string][] }) {
    return (
        <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
            {items.map(([clase, texto]) => (
                <span key={texto} className="flex items-center gap-1.5">
                    <span
                        className={`inline-block size-2.5 rounded-sm ${clase}`}
                    />
                    {texto}
                </span>
            ))}
        </div>
    );
}

/** Barras horizontales; `total` null significa "< mínimo" (grupo pequeño oculto). */
export function BarrasHorizontales({
    filas,
    clase = 'bg-primary',
    minimo,
}: {
    filas: { etiqueta: string; total: number | null }[];
    clase?: string;
    minimo: number;
}) {
    const maximo = Math.max(1, ...filas.map((f) => f.total ?? 0));

    return (
        <ul className="space-y-2">
            {filas.map((f) => (
                <li key={f.etiqueta} className="text-sm">
                    <div className="mb-0.5 flex justify-between">
                        <span>{f.etiqueta}</span>
                        <span className="text-muted-foreground">
                            {f.total === null ? `< ${minimo}` : f.total}
                        </span>
                    </div>
                    <div className="h-2.5 rounded bg-muted">
                        <div
                            className={`h-full rounded ${clase}`}
                            style={{
                                width: `${((f.total ?? 0) / maximo) * 100}%`,
                            }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}
