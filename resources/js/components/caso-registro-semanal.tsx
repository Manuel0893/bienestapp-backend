import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    EmergenciaBadge,
    EstadoCheckInBadge,
} from '@/components/estado-checkin-badge';
import { COLOR_ESTADO, type EstadoCheckIn } from '@/lib/estados-checkin';
import { cn } from '@/lib/utils';

export type RegistroSemanal = {
    dias: {
        fecha: string;
        etiqueta: string;
        estado: EstadoCheckIn | null;
        estado_etiqueta: string | null;
        motivo_etiqueta: string | null;
        submotivo_etiqueta: string | null;
        emergencia: boolean;
        hora: string | null;
        nota: string | null;
    }[];
    conteo: {
        bien: number;
        mal: number;
        omitidos: number;
    };
    motivos: { valor: string; etiqueta: string; total: number }[];
};

/** Lo que la persona marcó en la app en los últimos 7 días, del más reciente al más antiguo. */
export function CasoRegistroSemanal({
    registro,
}: {
    registro: RegistroSemanal;
}) {
    const { dias, conteo, motivos } = registro;
    const conMotivo = motivos.filter((m) => m.total > 0);
    // Lo último que la persona especificó en la app (los días vienen del más reciente al más antiguo).
    const reporte = dias.find((d) => d.motivo_etiqueta !== null);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Registro de la semana</CardTitle>
                <CardDescription>
                    {conteo.bien} bien · {conteo.mal} mal · {conteo.omitidos}{' '}
                    sin respuesta
                </CardDescription>
                {conMotivo.length > 0 && (
                    <CardDescription>
                        Motivos:{' '}
                        {conMotivo
                            .map((m) => `${m.etiqueta} (${m.total})`)
                            .join(' · ')}
                    </CardDescription>
                )}
            </CardHeader>
            <CardContent>
                {reporte && (
                    <div className="mb-4 rounded-lg border bg-muted/40 p-3 text-sm">
                        <p className="text-xs text-muted-foreground">
                            Último motivo indicado por la persona ·{' '}
                            <span className="capitalize">
                                {reporte.etiqueta}
                            </span>
                        </p>
                        <p className="mt-1 font-medium">
                            {reporte.motivo_etiqueta}
                            {reporte.submotivo_etiqueta
                                ? ` · ${reporte.submotivo_etiqueta}`
                                : ''}
                        </p>
                    </div>
                )}
                <div
                    className="mb-4 flex gap-1"
                    role="img"
                    aria-label="Registro de los últimos 7 días, de más antiguo a más reciente"
                >
                    {[...dias].reverse().map((d) => (
                        <span
                            key={d.fecha}
                            title={`${d.fecha}: ${d.estado_etiqueta ?? 'sin registro'}${d.motivo_etiqueta ? ` (${d.motivo_etiqueta}${d.submotivo_etiqueta ? ` · ${d.submotivo_etiqueta}` : ''})` : ''}`}
                            className={cn(
                                'size-5 rounded-full',
                                d.emergencia &&
                                    'ring-2 ring-red-600 ring-offset-2 ring-offset-card',
                                d.estado
                                    ? COLOR_ESTADO[d.estado]
                                    : 'border border-dashed border-muted-foreground/40',
                            )}
                        />
                    ))}
                </div>
                <h3 className="mb-2 text-sm font-semibold">Detalle por día</h3>
                <ul className="space-y-2 text-sm">
                    {dias.map((d) => (
                        <li
                            key={d.fecha}
                            className={cn(
                                'rounded-lg border bg-card p-3',
                                d.emergencia &&
                                    'border-red-600 bg-red-600/5 ring-1 ring-red-600',
                            )}
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-medium capitalize">
                                    {d.etiqueta}
                                </span>
                                <span className="flex items-center gap-2 text-xs text-muted-foreground">
                                    {d.emergencia && <EmergenciaBadge />}
                                    {d.estado ? (
                                        <EstadoCheckInBadge
                                            estado={d.estado}
                                            etiqueta={d.estado_etiqueta ?? ''}
                                        />
                                    ) : (
                                        'Sin registro'
                                    )}
                                    {d.hora}
                                </span>
                            </div>
                            {d.motivo_etiqueta && (
                                <p className="mt-2 text-muted-foreground">
                                    <span className="text-xs uppercase">
                                        Motivo
                                    </span>
                                    <br />
                                    <span className="text-foreground">
                                        {d.motivo_etiqueta}
                                        {d.submotivo_etiqueta
                                            ? ` · ${d.submotivo_etiqueta}`
                                            : ''}
                                    </span>
                                </p>
                            )}
                            {d.nota && (
                                <p className="mt-2 border-l-2 pl-3 text-muted-foreground italic">
                                    «{d.nota}»
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
