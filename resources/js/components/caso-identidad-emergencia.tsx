import { router, useHttp } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import AlertError from '@/components/alert-error';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { identidad } from '@/routes/panel/casos';
import type { Emergencia, IdentidadRevelada } from '@/types';

/**
 * Protocolo de emergencia: permite ver la identidad real de la persona en un caso rojo.
 *
 * Los datos NO vienen con la página: se piden por separado, con un motivo obligatorio que
 * queda en la línea de tiempo. Viven solo en el estado de este componente y se borran al
 * cerrar el diálogo.
 */
export function CasoIdentidadEmergencia({
    casoId,
    emergencia,
}: {
    casoId: number;
    emergencia: Emergencia;
}) {
    const [abierto, setAbierto] = useState(false);
    const [datos, setDatos] = useState<IdentidadRevelada | null>(null);
    // useHttp envía la petición como JSON sin navegar ni guardar nada en la sesión.
    const http = useHttp<{ motivo: string }, IdentidadRevelada>({ motivo: '' });

    if (!emergencia.disponible) {
        return null;
    }

    function cambiarApertura(valor: boolean) {
        setAbierto(valor);

        if (!valor) {
            setDatos(null);
            http.reset();
            http.clearErrors();
        }
    }

    function consultar(evento: FormEvent) {
        evento.preventDefault();

        http.post(identidad.url(casoId), {
            onSuccess: (respuesta) => {
                setDatos(respuesta);
                // La consulta quedó registrada: se refresca la línea de tiempo.
                router.reload({ only: ['eventos'] });
            },
        })
            // Los errores (422, 403) ya quedan en `http.errors`; aquí solo se evita
            // un "unhandled rejection" en la consola.
            .catch(() => undefined);
    }

    const errorAccion = (http.errors as Record<string, string | undefined>)
        .accion;

    return (
        <Card className="border-destructive/40">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <ShieldAlert className="size-5 text-destructive" />
                    Protocolo de emergencia
                </CardTitle>
                <CardDescription>
                    Solo para casos amarillos y rojos. Ver la identidad real de
                    la persona deja un registro permanente en la línea de
                    tiempo.
                </CardDescription>
            </CardHeader>

            <CardContent>
                {!emergencia.consentimiento ? (
                    <p className="text-sm text-muted-foreground">
                        Esta persona no autorizó el uso de su identidad en
                        emergencias, por eso no es posible consultarla.
                    </p>
                ) : (
                    <Dialog open={abierto} onOpenChange={cambiarApertura}>
                        <DialogTrigger asChild>
                            <Button variant="destructive">
                                Ver identidad real
                            </Button>
                        </DialogTrigger>

                        <DialogContent>
                            <DialogTitle>Identidad de la persona</DialogTitle>

                            {datos ? (
                                <>
                                    <DialogDescription>
                                        Estos datos se muestran solo aquí y se
                                        borran al cerrar la ventana. La consulta
                                        quedó registrada.
                                    </DialogDescription>
                                    <dl className="divide-y divide-border text-sm">
                                        <Fila etiqueta="Nombre">
                                            {datos.nombre_completo ?? '—'}
                                        </Fila>
                                        <Fila etiqueta="RUT">
                                            {datos.rut ?? '—'}
                                        </Fila>
                                        <Fila etiqueta="Teléfono">
                                            {datos.telefono}
                                        </Fila>
                                    </dl>
                                    <DialogFooter>
                                        <DialogClose asChild>
                                            <Button type="button">
                                                Cerrar
                                            </Button>
                                        </DialogClose>
                                    </DialogFooter>
                                </>
                            ) : (
                                <form
                                    onSubmit={consultar}
                                    className="space-y-4"
                                >
                                    <DialogDescription>
                                        Úsalo solo ante un riesgo inmediato.
                                        Debes indicar el motivo; quedará
                                        registrado con tu nombre.
                                    </DialogDescription>

                                    {errorAccion && (
                                        <AlertError
                                            title="No se pudo consultar"
                                            errors={[errorAccion]}
                                        />
                                    )}

                                    <div className="grid gap-2">
                                        <Label htmlFor="motivo">Motivo</Label>
                                        <Textarea
                                            id="motivo"
                                            rows={3}
                                            maxLength={500}
                                            value={http.data.motivo}
                                            onChange={(e) =>
                                                http.setData(
                                                    'motivo',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={http.errors.motivo}
                                        />
                                    </div>

                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                            >
                                                Cancelar
                                            </Button>
                                        </DialogClose>
                                        <Button
                                            type="submit"
                                            variant="destructive"
                                            disabled={http.processing}
                                        >
                                            Consultar identidad
                                        </Button>
                                    </DialogFooter>
                                </form>
                            )}
                        </DialogContent>
                    </Dialog>
                )}
            </CardContent>
        </Card>
    );
}

/** Fila "etiqueta: valor" de los datos revelados. */
function Fila({
    etiqueta,
    children,
}: {
    etiqueta: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex justify-between gap-4 py-2">
            <dt className="text-muted-foreground">{etiqueta}</dt>
            <dd className="text-right font-medium">{children}</dd>
        </div>
    );
}
