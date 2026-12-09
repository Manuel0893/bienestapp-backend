import { Head, Link, usePoll } from '@inertiajs/react';
import { animate, stagger } from 'animejs';
import { useLayoutEffect, useMemo, useRef, useState } from 'react';
import {
    EmergenciaBadge,
    EstadoCheckInBadge,
} from '@/components/estado-checkin-badge';
import Heading from '@/components/heading';
import {
    COLOR_ESTADO,
    type EstadoCheckIn as Estado,
} from '@/lib/estados-checkin';
import { usePrefersReducedMotion } from '@/hooks/use-prefers-reduced-motion';
import { formatearFecha, hace } from '@/lib/fechas';
import { cn } from '@/lib/utils';
import { index as casosIndex, show } from '@/routes/panel/casos';
import { index } from '@/routes/panel/registro';

type Nivel = 'rojo' | 'amarillo' | 'verde';

type Persona = {
    id: number;
    alias: string;
    comuna: string | null;
    nivel: Nivel;
    semana: {
        fecha: string;
        dia: string;
        hora: string | null;
        estado: Estado | null;
        etiqueta: string | null;
        motivo: string | null;
        submotivo: string | null;
        nota: string | null;
        emergencia: boolean;
    }[];
    en_emergencia: boolean;
    conteo: { bien: number; mal: number; omitidos: number };
    respondio_hoy: boolean;
    ultimo_estado: Estado | null;
    ultimo_etiqueta: string | null;
    ultimo_motivo: string | null;
    ultimo_submotivo: string | null;
    ultimo_at: string | null;
    caso_id: number | null;
};

type Reciente = {
    id: number;
    alias: string;
    estado: Estado;
    etiqueta: string;
    motivo: string | null;
    submotivo: string | null;
    registrado_at: string;
};

type Motivo = { valor: string; etiqueta: string; total: number };

type Props = {
    personas: Persona[];
    recientes: Reciente[];
    resumen: {
        rojo: number;
        amarillo: number;
        verde: number;
        total: number;
        sin_respuesta_hoy: number;
    };
    motivos: Motivo[];
    dias: { fecha: string; etiqueta: string }[];
    generado_at: string;
};

type Orden = 'nivel' | 'reciente' | 'alias';

const NIVELES: Record<
    Nivel,
    { etiqueta: string; barra: string; fondo: string }
> = {
    rojo: {
        etiqueta: 'Rojo',
        barra: 'bg-red-500',
        fondo: 'border-red-500/40 bg-red-500/10',
    },
    amarillo: {
        etiqueta: 'Amarillo',
        barra: 'bg-amber-400',
        fondo: 'border-amber-400/40 bg-amber-400/10',
    },
    verde: {
        etiqueta: 'Verde',
        barra: 'bg-emerald-500',
        fondo: 'border-emerald-500/40 bg-emerald-500/10',
    },
};

const PESO: Record<Nivel, number> = { rojo: 0, amarillo: 1, verde: 2 };

const ORDENES: { valor: Orden; etiqueta: string }[] = [
    { valor: 'nivel', etiqueta: 'Por nivel' },
    { valor: 'reciente', etiqueta: 'Último registro' },
    { valor: 'alias', etiqueta: 'Alias' },
];

function ordenar(personas: Persona[], orden: Orden): Persona[] {
    const copia = [...personas];

    return copia.sort((a, b) => {
        if (orden === 'alias') {
            return a.alias.localeCompare(b.alias, 'es');
        }

        if (orden === 'reciente') {
            return (b.ultimo_at ?? '').localeCompare(a.ultimo_at ?? '');
        }

        return (
            PESO[a.nivel] - PESO[b.nivel] ||
            a.alias.localeCompare(b.alias, 'es')
        );
    });
}

export default function RegistroIndex({
    personas,
    recientes,
    resumen,
    motivos,
    dias,
    generado_at,
}: Props) {
    const [orden, setOrden] = useState<Orden>('nivel');
    const [filtro, setFiltro] = useState<Nivel | null>(null);
    // Personas cuyo detalle por día está desplegado.
    const [abiertos, setAbiertos] = useState<Set<number>>(new Set());

    const alternar = (id: number) =>
        setAbiertos((actual) => {
            const nuevo = new Set(actual);
            if (!nuevo.delete(id)) {
                nuevo.add(id);
            }

            return nuevo;
        });
    const sinMovimiento = usePrefersReducedMotion();

    // Los registros nuevos aparecen solos, sin recargar la página.
    usePoll(30000, {
        only: ['personas', 'recientes', 'resumen', 'motivos', 'generado_at'],
    });

    const visibles = useMemo(
        () =>
            ordenar(personas, orden).filter(
                (p) => filtro === null || p.nivel === filtro,
            ),
        [personas, orden, filtro],
    );

    // Animación de reordenamiento (técnica FLIP): se guarda dónde estaba cada fila, y tras reordenar
    // se anima desde la posición vieja hasta la nueva con anime.js.
    const contenedor = useRef<HTMLUListElement>(null);
    const posiciones = useRef(new Map<string, number>());
    const primeraVez = useRef(true);

    useLayoutEffect(() => {
        const lista = contenedor.current;

        if (!lista) {
            return;
        }

        const filas = Array.from(
            lista.querySelectorAll<HTMLElement>('[data-fila]'),
        );
        const nuevas = new Map<string, number>();

        filas.forEach((fila) =>
            nuevas.set(fila.dataset.fila ?? '', fila.offsetTop),
        );

        if (!sinMovimiento) {
            if (primeraVez.current) {
                animate(filas, {
                    opacity: [0, 1],
                    translateY: [16, 0],
                    delay: stagger(40),
                    duration: 450,
                    ease: 'outQuad',
                });
                animate(lista.querySelectorAll('[data-punto]'), {
                    scale: [0, 1],
                    delay: stagger(8, { start: 250 }),
                    duration: 300,
                    ease: 'outBack',
                });
            } else {
                filas.forEach((fila) => {
                    const antes = posiciones.current.get(
                        fila.dataset.fila ?? '',
                    );
                    const ahora = nuevas.get(fila.dataset.fila ?? '') ?? 0;

                    if (antes === undefined) {
                        animate(fila, {
                            opacity: [0, 1],
                            duration: 350,
                            ease: 'outQuad',
                        });
                    } else if (antes !== ahora) {
                        animate(fila, {
                            translateY: [antes - ahora, 0],
                            duration: 550,
                            ease: 'outCubic',
                        });
                    }
                });
            }
        }

        posiciones.current = nuevas;
        primeraVez.current = false;
    }, [visibles, sinMovimiento]);

    return (
        <>
            <Head title="Registro" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Registro diario"
                    description="Lo que las personas marcan en la app y cómo va su semana. Solo se muestra el alias de quienes dieron su permiso para compartir."
                />

                <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
                    {(['rojo', 'amarillo', 'verde'] as Nivel[]).map((nivel) => (
                        <button
                            key={nivel}
                            type="button"
                            aria-pressed={filtro === nivel}
                            onClick={() =>
                                setFiltro(filtro === nivel ? null : nivel)
                            }
                            className={cn(
                                'rounded-lg border p-3 text-left transition',
                                NIVELES[nivel].fondo,
                                filtro === nivel && 'ring-2 ring-ring',
                            )}
                        >
                            <div className="flex items-center gap-2 text-sm">
                                <span
                                    className={cn(
                                        'size-2.5 rounded-full',
                                        NIVELES[nivel].barra,
                                    )}
                                />
                                {NIVELES[nivel].etiqueta}
                            </div>
                            <div className="text-2xl font-semibold tabular-nums">
                                {resumen[nivel]}
                            </div>
                        </button>
                    ))}
                    <div className="rounded-lg border p-3">
                        <div className="text-sm text-muted-foreground">
                            Sin respuesta hoy
                        </div>
                        <div className="text-2xl font-semibold tabular-nums">
                            {resumen.sin_respuesta_hoy}
                        </div>
                    </div>
                </div>

                <section
                    aria-label="Motivos de la semana"
                    className="space-y-2"
                >
                    <h2 className="text-base font-semibold">
                        Motivos de la semana
                    </h2>
                    <ul className="grid grid-cols-2 gap-3 md:grid-cols-4">
                        {motivos.map((m) => (
                            <li key={m.valor} className="rounded-lg border p-3">
                                <div className="text-sm text-muted-foreground">
                                    {m.etiqueta}
                                </div>
                                <div className="text-2xl font-semibold tabular-nums">
                                    {m.total}
                                </div>
                            </li>
                        ))}
                    </ul>
                    <p className="text-xs text-muted-foreground">
                        Cuenta un registro por persona y día, solo cuando eligió
                        un motivo (los estados «bien» no lo piden).
                    </p>
                </section>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <section className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="text-base font-semibold">
                                Personas ({visibles.length}
                                {filtro ? ` de ${resumen.total}` : ''})
                            </h2>
                            <div
                                className="flex gap-1 rounded-md border p-0.5"
                                role="group"
                                aria-label="Ordenar"
                            >
                                {ORDENES.map((o) => (
                                    <button
                                        key={o.valor}
                                        type="button"
                                        aria-pressed={orden === o.valor}
                                        onClick={() => setOrden(o.valor)}
                                        className={cn(
                                            'rounded px-2.5 py-1 text-sm',
                                            orden === o.valor
                                                ? 'bg-primary text-primary-foreground'
                                                : 'text-muted-foreground hover:bg-muted',
                                        )}
                                    >
                                        {o.etiqueta}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="hidden items-center gap-1 pr-3 pl-5 text-xs text-muted-foreground sm:flex">
                            <span className="flex-1">Persona</span>
                            <span className="flex gap-1">
                                {dias.map((d) => (
                                    <span
                                        key={d.fecha}
                                        className="w-5 text-center"
                                    >
                                        {d.etiqueta.slice(0, 2)}
                                    </span>
                                ))}
                            </span>
                        </div>

                        {visibles.length === 0 ? (
                            <p className="rounded-lg border p-6 text-center text-sm text-muted-foreground">
                                {resumen.total === 0
                                    ? 'Aún no hay personas que hayan dado su permiso para compartir su registro.'
                                    : 'Ninguna persona en este nivel.'}
                            </p>
                        ) : (
                            <ul ref={contenedor} className="space-y-2">
                                {visibles.map((p) => (
                                    <li
                                        key={p.id}
                                        data-fila={p.id}
                                        className={cn(
                                            'overflow-hidden rounded-lg border bg-card',
                                            p.en_emergencia &&
                                                'border-red-600 ring-1 ring-red-600',
                                        )}
                                    >
                                        <div className="flex items-stretch">
                                            <span
                                                className={cn(
                                                    'w-1.5 shrink-0',
                                                    NIVELES[p.nivel].barra,
                                                )}
                                                aria-hidden
                                            />
                                            <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-4 gap-y-2 p-3">
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex items-center gap-2">
                                                        <span className="truncate font-medium">
                                                            {p.alias}
                                                        </span>
                                                        <span className="text-xs text-muted-foreground">
                                                            {
                                                                NIVELES[p.nivel]
                                                                    .etiqueta
                                                            }
                                                        </span>
                                                        {p.en_emergencia && (
                                                            <EmergenciaBadge />
                                                        )}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {p.ultimo_at &&
                                                        p.ultimo_estado ? (
                                                            <span className="inline-flex flex-wrap items-center gap-x-2 gap-y-1">
                                                                <EstadoCheckInBadge
                                                                    estado={
                                                                        p.ultimo_estado
                                                                    }
                                                                    etiqueta={
                                                                        p.ultimo_etiqueta ??
                                                                        ''
                                                                    }
                                                                />
                                                                {p.ultimo_motivo && (
                                                                    <span>
                                                                        {
                                                                            p.ultimo_motivo
                                                                        }
                                                                        {p.ultimo_submotivo
                                                                            ? ` · ${p.ultimo_submotivo}`
                                                                            : ''}
                                                                    </span>
                                                                )}
                                                                <span>
                                                                    ·{' '}
                                                                    {hace(
                                                                        p.ultimo_at,
                                                                    )}
                                                                </span>
                                                            </span>
                                                        ) : (
                                                            'Sin registros esta semana'
                                                        )}
                                                        {!p.respondio_hoy &&
                                                            ' · sin respuesta hoy'}
                                                        {p.comuna
                                                            ? ` · ${p.comuna}`
                                                            : ''}
                                                    </div>
                                                    <div className="mt-1 text-xs text-muted-foreground">
                                                        Semana: {p.conteo.bien}{' '}
                                                        bien · {p.conteo.mal}{' '}
                                                        mal ·{' '}
                                                        {p.conteo.omitidos} sin
                                                        respuesta
                                                    </div>
                                                </div>
                                                <div
                                                    className="flex gap-1"
                                                    role="img"
                                                    aria-label="Registro de los últimos 7 días"
                                                >
                                                    {p.semana.map((d) => (
                                                        <span
                                                            key={d.fecha}
                                                            data-punto
                                                            title={`${d.fecha}: ${d.etiqueta ?? 'sin registro'}${d.motivo ? ` (${d.motivo}${d.submotivo ? ` · ${d.submotivo}` : ''})` : ''}`}
                                                            className={cn(
                                                                'size-5 rounded-full',
                                                                d.emergencia &&
                                                                    'ring-2 ring-red-600 ring-offset-2 ring-offset-card',
                                                                d.estado
                                                                    ? COLOR_ESTADO[
                                                                          d
                                                                              .estado
                                                                      ]
                                                                    : 'border border-dashed border-muted-foreground/40',
                                                            )}
                                                        />
                                                    ))}
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        alternar(p.id)
                                                    }
                                                    aria-expanded={abiertos.has(
                                                        p.id,
                                                    )}
                                                    className="text-sm text-primary underline-offset-4 hover:underline"
                                                >
                                                    {abiertos.has(p.id)
                                                        ? 'Ocultar detalle'
                                                        : 'Ver detalle por día'}
                                                </button>
                                                {p.caso_id !== null && (
                                                    <Link
                                                        href={show(p.caso_id)}
                                                        className="text-sm text-primary underline-offset-4 hover:underline"
                                                    >
                                                        Ver caso
                                                    </Link>
                                                )}
                                            </div>
                                        </div>
                                        {abiertos.has(p.id) && (
                                            <DetalleDias semana={p.semana} />
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}

                        <Leyenda />
                    </section>

                    <section className="space-y-3">
                        <h2 className="text-base font-semibold">
                            Registros recientes
                        </h2>
                        {recientes.length === 0 ? (
                            <p className="rounded-lg border p-6 text-center text-sm text-muted-foreground">
                                Todavía no hay registros.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {recientes.map((r) => (
                                    <li
                                        key={r.id}
                                        className="flex items-center gap-3 px-3 py-2 text-sm"
                                    >
                                        <EstadoCheckInBadge
                                            estado={r.estado}
                                            etiqueta={r.etiqueta}
                                            className="shrink-0"
                                        />
                                        <span className="min-w-0 flex-1 truncate">
                                            <strong className="font-medium">
                                                {r.alias}
                                            </strong>
                                            {r.motivo ? ` · ${r.motivo}` : ''}
                                            {r.submotivo
                                                ? ` · ${r.submotivo}`
                                                : ''}
                                        </span>
                                        <span
                                            className="shrink-0 text-xs text-muted-foreground"
                                            title={formatearFecha(
                                                r.registrado_at,
                                            )}
                                        >
                                            {hace(r.registrado_at)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>

                <p className="text-xs text-muted-foreground">
                    El nivel sigue al caso abierto de la persona (rojo o
                    amarillo); sin caso, varias respuestas negativas en la
                    semana la marcan en amarillo. El texto escrito por la
                    persona solo lo ve el profesional asignado a su caso. En
                    rojo se marca la emergencia (botón de ayuda). Actualizado{' '}
                    {formatearFecha(generado_at)} ·{' '}
                    <Link
                        href={casosIndex()}
                        className="underline underline-offset-4"
                    >
                        Ir a la bandeja de casos
                    </Link>
                </p>
            </div>
        </>
    );
}

/** Lista día por día de lo que la persona marcó en la app (sin las notas), del más reciente al más antiguo. */
function DetalleDias({ semana }: { semana: Persona['semana'] }) {
    return (
        <ul className="divide-y border-t bg-muted/30 text-sm">
            {[...semana].reverse().map((d) => (
                <li
                    key={d.fecha}
                    className={cn(
                        'grid grid-cols-[7rem_1fr_auto] items-start gap-x-3 gap-y-1 px-4 py-2',
                        d.emergencia && 'bg-red-600/10',
                    )}
                >
                    <span className="capitalize">{d.dia}</span>
                    <span className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                        {d.emergencia && <EmergenciaBadge />}
                        {d.estado ? (
                            <EstadoCheckInBadge
                                estado={d.estado}
                                etiqueta={d.etiqueta ?? ''}
                            />
                        ) : (
                            <span className="text-muted-foreground">
                                Sin registro
                            </span>
                        )}
                        {d.motivo && (
                            <span className="text-muted-foreground">
                                {d.motivo}
                                {d.submotivo ? ` · ${d.submotivo}` : ''}
                            </span>
                        )}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {d.hora ?? ''}
                    </span>
                    {d.nota && (
                        <p className="col-start-2 col-end-4 border-l-2 pl-3 text-muted-foreground italic">
                            «{d.nota}»
                        </p>
                    )}
                </li>
            ))}
        </ul>
    );
}

function Leyenda() {
    const items: [Estado, string][] = [
        ['bien', 'Bien'],
        ['mal', 'Mal'],
        ['omitido', 'Sin respuesta'],
    ];

    return (
        <div className="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs text-muted-foreground">
            {items.map(([estado, etiqueta]) => (
                <span key={estado} className="flex items-center gap-1.5">
                    <span
                        className={cn(
                            'size-3 rounded-full',
                            COLOR_ESTADO[estado],
                        )}
                    />
                    {etiqueta}
                </span>
            ))}
            <span className="flex items-center gap-1.5">
                <span className="size-3 rounded-full border border-dashed border-muted-foreground/40" />
                Sin registro
            </span>
            <span className="flex items-center gap-1.5">
                <span className="size-3 rounded-full bg-red-600 ring-2 ring-red-600/30" />
                Emergencia (botón de ayuda)
            </span>
        </div>
    );
}

RegistroIndex.layout = {
    breadcrumbs: [
        {
            title: 'Registro',
            href: index(),
        },
    ],
};
