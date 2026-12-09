import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { aInputLocal } from '@/lib/fechas';
import { store, update } from '@/routes/panel/turnos';
import type { ProfesionalOpcion, Turno } from '@/types';

type Asignacion = Record<number, '' | 'titular' | 'respaldo'>;

/**
 * Diálogo para crear un turno (sin `turno`) o editar uno existente.
 * Cada profesional se asigna como titular, respaldo o ninguno.
 */
export function TurnoFormDialog({
    turno,
    profesionales,
    children,
}: {
    turno?: Turno;
    profesionales: ProfesionalOpcion[];
    /** Botón que abre el diálogo. */
    children: ReactNode;
}) {
    const [abierto, setAbierto] = useState(false);

    // Estado inicial: en edición, los roles actuales del turno.
    const rolesIniciales = (): Asignacion =>
        Object.fromEntries(
            (turno?.profesionales ?? []).map((p) => [
                p.id,
                p.rol as 'titular' | 'respaldo',
            ]),
        );

    const form = useForm({
        inicio: turno ? aInputLocal(turno.inicio) : '',
        fin: turno ? aInputLocal(turno.fin) : '',
        roles: rolesIniciales(),
    });

    function enviar(evento: FormEvent) {
        evento.preventDefault();

        // Se envía en el formato que espera el servidor: fechas ISO (el navegador las pasa a UTC)
        // y solo los profesionales con rol.
        form.transform((datos) => ({
            inicio: datos.inicio ? new Date(datos.inicio).toISOString() : '',
            fin: datos.fin ? new Date(datos.fin).toISOString() : '',
            profesionales: Object.entries(datos.roles)
                .filter(([, rol]) => rol !== '')
                .map(([id, rol]) => ({ profesional_id: Number(id), rol })),
        }));

        const opciones = {
            preserveScroll: true,
            onSuccess: () => {
                setAbierto(false);

                if (!turno) {
                    form.reset();
                }
            },
        };

        if (turno) {
            form.put(update.url(turno.id), opciones);
        } else {
            form.post(store.url(), opciones);
        }
    }

    const errores = form.errors as Record<string, string | undefined>;

    return (
        <Dialog
            open={abierto}
            onOpenChange={(valor) => {
                setAbierto(valor);

                if (!valor) {
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>{children}</DialogTrigger>

            <DialogContent>
                <DialogTitle>
                    {turno ? 'Editar turno' : 'Nuevo turno'}
                </DialogTitle>
                <DialogDescription>
                    Define el período y quién cubre la guardia. Necesita al
                    menos un titular.
                </DialogDescription>

                <form onSubmit={enviar} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="inicio">Inicio</Label>
                            <Input
                                id="inicio"
                                type="datetime-local"
                                value={form.data.inicio}
                                onChange={(e) =>
                                    form.setData('inicio', e.target.value)
                                }
                            />
                            <InputError message={errores.inicio} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="fin">Fin</Label>
                            <Input
                                id="fin"
                                type="datetime-local"
                                value={form.data.fin}
                                onChange={(e) =>
                                    form.setData('fin', e.target.value)
                                }
                            />
                            <InputError message={errores.fin} />
                        </div>
                    </div>

                    <fieldset className="space-y-2">
                        <legend className="text-sm font-medium">
                            Profesionales
                        </legend>
                        {profesionales.map((p) => (
                            <div
                                key={p.id}
                                className="flex items-center justify-between gap-3 text-sm"
                            >
                                <Label htmlFor={`rol-${p.id}`}>
                                    {p.nombre}
                                </Label>
                                <select
                                    id={`rol-${p.id}`}
                                    value={form.data.roles[p.id] ?? ''}
                                    onChange={(e) =>
                                        form.setData('roles', {
                                            ...form.data.roles,
                                            [p.id]: e.target
                                                .value as Asignacion[number],
                                        })
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="">No asignado</option>
                                    <option value="titular">Titular</option>
                                    <option value="respaldo">Respaldo</option>
                                </select>
                            </div>
                        ))}
                        <InputError message={errores.profesionales} />
                    </fieldset>

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            {turno ? 'Guardar cambios' : 'Crear turno'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
