import { Phone } from 'lucide-react';
import { CasoAccionDialog } from '@/components/caso-accion-dialog';
import InputError from '@/components/input-error';
import { PulsoRojo } from '@/components/pulso-rojo';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { formatearFecha } from '@/lib/fechas';
import { store } from '@/routes/panel/casos/llamadas';
import type { DestinatarioLlamada, LlamadaCaso } from '@/types';

const claseSelect =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Caso rojo: constancia de las llamadas (a quién se llamó, qué profesional lo hizo y qué se acordó).
 * El sistema no llama: lo hace el profesional y aquí deja el registro.
 */
export function CasoLlamadas({
    casoId,
    destinatarios,
    llamadas,
}: {
    casoId: number;
    destinatarios: DestinatarioLlamada[];
    llamadas: LlamadaCaso[];
}) {
    return (
        <PulsoRojo activo={destinatarios.length > 0} className="rounded-xl">
            <Card className="border-destructive/60">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Phone className="size-5 text-destructive" />
                        Contacto con la institución de prevención
                    </CardTitle>
                    <CardDescription>
                        Deja constancia de tus contactos con la institución de
                        prevención (ACHS, Mutual o IST): con quién hablaste y
                        qué se acordó queda en el caso con tu nombre. La
                        decisión de las diligencias es de la institución.
                    </CardDescription>
                </CardHeader>

                <CardContent className="space-y-4">
                    {destinatarios.length > 0 && (
                        <>
                            <CasoAccionDialog
                                accion={store.form(casoId)}
                                titulo="Registrar llamada"
                                descripcion="Deja constancia de la llamada. El texto queda cifrado y solo lo ves tú; en la línea de tiempo se verá a quién llamaste y quién lo hizo."
                                etiquetaBoton="Registrar llamada"
                                etiquetaConfirmar="Guardar constancia"
                                variante="destructive"
                                detalleObligatorio
                                etiquetaDetalle="¿Qué ocurrió? (con quién hablaste, folio, qué se acordó)"
                                maxDetalle={1000}
                                campos={(errores) => (
                                    <div className="grid gap-2">
                                        <Label htmlFor="destinatario">
                                            ¿A quién llamaste?
                                        </Label>
                                        <select
                                            id="destinatario"
                                            name="destinatario"
                                            required
                                            defaultValue=""
                                            className={claseSelect}
                                        >
                                            <option value="" disabled>
                                                Elige…
                                            </option>
                                            {destinatarios.map((d) => (
                                                <option
                                                    key={d.valor}
                                                    value={d.valor}
                                                >
                                                    {d.etiqueta}
                                                    {d.telefono
                                                        ? ` (${d.telefono})`
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errores.destinatario}
                                        />
                                    </div>
                                )}
                            />
                        </>
                    )}

                    {llamadas.length > 0 && (
                        <ul className="space-y-3">
                            {llamadas.map((llamada) => (
                                <li
                                    key={llamada.id}
                                    className="rounded-lg border p-3 text-sm"
                                >
                                    <p className="font-medium">
                                        {llamada.destinatario_etiqueta}
                                        {llamada.telefono
                                            ? ` (${llamada.telefono})`
                                            : ''}
                                    </p>
                                    <p className="whitespace-pre-wrap">
                                        {llamada.detalle}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {llamada.autor} ·{' '}
                                        {formatearFecha(llamada.creado_at)}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </PulsoRojo>
    );
}
