import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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

type Props = {
    /** Objeto `.form()` de Wayfinder (action + method). */
    accion: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    titulo: string;
    descripcion: string;
    etiquetaBoton: string;
    etiquetaConfirmar: string;
    variante?: ComponentProps<typeof Button>['variant'];
    /** Campos extra del formulario, antes del detalle (p. ej. el destino de una derivación). */
    campos?: (errors: Record<string, string>) => ReactNode;
    /** Si el detalle es la constancia obligatoria de la acción (p. ej. una llamada). */
    detalleObligatorio?: boolean;
    etiquetaDetalle?: string;
    maxDetalle?: number;
};

/**
 * Botón que abre un diálogo de confirmación con un campo "detalle" opcional
 * y envía la acción al servidor. Se cierra solo si la acción tuvo éxito.
 */
export function CasoAccionDialog({
    accion,
    titulo,
    descripcion,
    etiquetaBoton,
    etiquetaConfirmar,
    variante = 'outline',
    campos,
    detalleObligatorio = false,
    etiquetaDetalle,
    maxDetalle = 500,
}: Props) {
    const [abierto, setAbierto] = useState(false);

    return (
        <Dialog open={abierto} onOpenChange={setAbierto}>
            <DialogTrigger asChild>
                <Button variant={variante}>{etiquetaBoton}</Button>
            </DialogTrigger>

            <DialogContent>
                <DialogTitle>{titulo}</DialogTitle>
                <DialogDescription>{descripcion}</DialogDescription>

                <Form
                    {...accion}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setAbierto(false)}
                    resetOnSuccess
                    className="space-y-4"
                >
                    {({ processing, errors, resetAndClearErrors }) => (
                        <>
                            {campos?.(errors)}

                            <div className="grid gap-2">
                                <Label htmlFor="detalle">
                                    {etiquetaDetalle ??
                                        (detalleObligatorio
                                            ? 'Detalle'
                                            : 'Detalle (opcional)')}
                                </Label>
                                <Textarea
                                    id="detalle"
                                    name="detalle"
                                    maxLength={maxDetalle}
                                    rows={3}
                                    required={detalleObligatorio}
                                />
                                <InputError message={errors.detalle} />
                            </div>

                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() => resetAndClearErrors()}
                                    >
                                        Cancelar
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant={
                                        variante === 'destructive'
                                            ? 'destructive'
                                            : 'default'
                                    }
                                    disabled={processing}
                                >
                                    {etiquetaConfirmar}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
