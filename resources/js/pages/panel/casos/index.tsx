import { Head, Link, router } from '@inertiajs/react';
import { CasoEstadoBadge } from '@/components/caso-estado-badge';
import { CasoNivelBadge } from '@/components/caso-nivel-badge';
import { FilaPulsoRojo } from '@/components/pulso-rojo';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { formatearFecha } from '@/lib/fechas';
import { index, show } from '@/routes/panel/casos';
import type { Caso, FiltrosCasos, Opcion, Paginado } from '@/types';

type Props = {
    casos: Paginado<Caso>;
    filtros: FiltrosCasos;
    opciones: { niveles: Opcion[]; estados: Opcion[] };
};

const claseSelect =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export default function CasosIndex({ casos, filtros, opciones }: Props) {
    // Cada cambio de filtro recarga la lista desde el servidor (sin los filtros vacíos).
    function filtrar(cambio: Partial<FiltrosCasos>) {
        const nuevos = { ...filtros, ...cambio };
        const datos = Object.fromEntries(
            Object.entries(nuevos).filter(([, valor]) => valor !== null),
        );

        router.get(index(), datos, { preserveState: true, replace: true });
    }

    const hayFiltros = Object.values(filtros).some((valor) => valor !== null);

    return (
        <>
            <Head title="Casos" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Bandeja de casos"
                    description="Casos amarillos y rojos. Los rojos y sin asignar aparecen primero."
                />

                <div className="flex flex-wrap items-center gap-3">
                    <select
                        aria-label="Nivel"
                        className={claseSelect}
                        value={filtros.nivel ?? ''}
                        onChange={(e) =>
                            filtrar({
                                nivel: (e.target.value ||
                                    null) as FiltrosCasos['nivel'],
                            })
                        }
                    >
                        <option value="">Todos los niveles</option>
                        {opciones.niveles.map((o) => (
                            <option key={o.valor} value={o.valor}>
                                {o.etiqueta}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Estado"
                        className={claseSelect}
                        value={filtros.estado ?? ''}
                        onChange={(e) =>
                            filtrar({
                                estado: (e.target.value ||
                                    null) as FiltrosCasos['estado'],
                            })
                        }
                    >
                        <option value="">Casos abiertos</option>
                        {opciones.estados.map((o) => (
                            <option key={o.valor} value={o.valor}>
                                {o.etiqueta}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Asignación"
                        className={claseSelect}
                        value={filtros.asignacion ?? ''}
                        onChange={(e) =>
                            filtrar({
                                asignacion: (e.target.value ||
                                    null) as FiltrosCasos['asignacion'],
                            })
                        }
                    >
                        <option value="">Todas las asignaciones</option>
                        <option value="mios">Mis casos</option>
                        <option value="sin_asignar">Sin asignar</option>
                    </select>

                    {hayFiltros && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.get(index(), {}, { replace: true })
                            }
                        >
                            Limpiar filtros
                        </Button>
                    )}
                </div>

                <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted/50 text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Nivel</th>
                                <th className="px-4 py-3 font-medium">
                                    Usuario
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Comuna
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Estado
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Profesional
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Abierto
                                </th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {casos.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No hay casos con estos filtros.
                                    </td>
                                </tr>
                            )}

                            {casos.data.map((caso) => (
                                <FilaPulsoRojo
                                    key={caso.id}
                                    // Solo los rojos abiertos laten y llevan una marca roja a la izquierda;
                                    // los amarillos se ven normales (monitoreo, sin alarma).
                                    activo={
                                        caso.nivel === 'rojo' &&
                                        caso.estado !== 'cerrado'
                                    }
                                    className={
                                        caso.nivel === 'rojo' &&
                                        caso.estado !== 'cerrado'
                                            ? 'border-l-4 border-l-destructive hover:bg-muted/30'
                                            : 'hover:bg-muted/30'
                                    }
                                >
                                    <td className="px-4 py-3">
                                        <CasoNivelBadge
                                            nivel={caso.nivel}
                                            etiqueta={caso.nivel_etiqueta}
                                        />
                                    </td>
                                    <td className="px-4 py-3 font-medium">
                                        {caso.alias}
                                    </td>
                                    <td className="px-4 py-3">
                                        {caso.comuna ?? '—'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <CasoEstadoBadge
                                            estado={caso.estado}
                                            etiqueta={caso.estado_etiqueta}
                                        />
                                    </td>
                                    <td className="px-4 py-3">
                                        {caso.profesional ?? 'Sin asignar'}
                                    </td>
                                    <td className="px-4 py-3 text-muted-foreground">
                                        {formatearFecha(caso.creado_at)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link href={show(caso.id)} prefetch>
                                                Ver
                                            </Link>
                                        </Button>
                                    </td>
                                </FilaPulsoRojo>
                            ))}
                        </tbody>
                    </table>
                </div>

                <div className="flex items-center justify-between text-sm text-muted-foreground">
                    <span>
                        {casos.meta.total === 0
                            ? 'Sin resultados'
                            : `${casos.meta.from}–${casos.meta.to} de ${casos.meta.total}`}
                    </span>

                    <div className="flex gap-2">
                        <Button
                            asChild={casos.links.prev !== null}
                            variant="outline"
                            size="sm"
                            disabled={casos.links.prev === null}
                        >
                            {casos.links.prev ? (
                                <Link href={casos.links.prev} preserveState>
                                    Anterior
                                </Link>
                            ) : (
                                <span>Anterior</span>
                            )}
                        </Button>
                        <Button
                            asChild={casos.links.next !== null}
                            variant="outline"
                            size="sm"
                            disabled={casos.links.next === null}
                        >
                            {casos.links.next ? (
                                <Link href={casos.links.next} preserveState>
                                    Siguiente
                                </Link>
                            ) : (
                                <span>Siguiente</span>
                            )}
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}

CasosIndex.layout = {
    breadcrumbs: [
        {
            title: 'Casos',
            href: index(),
        },
    ],
};
