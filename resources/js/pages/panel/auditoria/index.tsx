import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { formatearFecha } from '@/lib/fechas';
import { index } from '@/routes/panel/auditoria';

type Registro = {
    id: number;
    accion: string;
    accion_etiqueta: string;
    actor: string | null;
    objetivo: string | null;
    detalle: string | null;
    creado_at: string;
};

/** Página de un `paginate()` de Laravel (sin Resource): trae las URLs de anterior y siguiente. */
type Pagina = {
    data: Registro[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    last_page: number;
    total: number;
};

export default function AuditoriaIndex({ registros }: { registros: Pagina }) {
    return (
        <>
            <Head title="Auditoría de cuentas" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Auditoría de cuentas"
                    description="Qué hizo cada administrador con las cuentas del panel. No incluye datos clínicos ni de las personas que usan la app."
                />

                {registros.data.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Aún no hay registros.
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {registros.data.map((r) => (
                            <li key={r.id} className="space-y-1 p-3 text-sm">
                                <p className="font-medium">
                                    {r.accion_etiqueta}
                                    {r.objetivo ? ` · ${r.objetivo}` : ''}
                                </p>
                                <p className="text-muted-foreground">
                                    {r.actor ?? 'Cuenta eliminada'} ·{' '}
                                    {formatearFecha(r.creado_at)}
                                </p>
                                {r.detalle && (
                                    <p className="whitespace-pre-wrap">
                                        {r.detalle}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                <div className="flex items-center justify-between text-sm text-muted-foreground">
                    <span>
                        Página {registros.current_page} de {registros.last_page}{' '}
                        · {registros.total} registros
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            asChild={registros.prev_page_url !== null}
                            disabled={registros.prev_page_url === null}
                        >
                            {registros.prev_page_url ? (
                                <Link href={registros.prev_page_url}>
                                    Anterior
                                </Link>
                            ) : (
                                <span>Anterior</span>
                            )}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            asChild={registros.next_page_url !== null}
                            disabled={registros.next_page_url === null}
                        >
                            {registros.next_page_url ? (
                                <Link href={registros.next_page_url}>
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

AuditoriaIndex.layout = {
    breadcrumbs: [{ title: 'Auditoría de cuentas', href: index() }],
};
