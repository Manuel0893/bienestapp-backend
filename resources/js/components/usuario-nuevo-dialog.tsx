import { useForm } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import { store } from '@/routes/panel/usuarios';

const claseSelect =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

export type RolOpcion = { valor: string; etiqueta: string };

/**
 * Diálogo para crear una cuenta. No pide contraseña: la persona recibe un correo con un enlace
 * para elegir la suya.
 */
export function UsuarioNuevoDialog({ roles }: { roles: RolOpcion[] }) {
    const [abierto, setAbierto] = useState(false);

    const form = useForm({
        nombre: '',
        email: '',
        rol: 'profesional',
        titulo: 'Psicólogo/a',
        registro_sis: '',
        limite_casos: 10,
        es_supervisor: false,
    });

    const esProfesional = form.data.rol === 'profesional';

    function enviar(evento: FormEvent) {
        evento.preventDefault();

        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setAbierto(false);
                form.reset();
            },
        });
    }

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
            <DialogTrigger asChild>
                <Button>
                    <UserPlus /> Nueva cuenta
                </Button>
            </DialogTrigger>

            <DialogContent>
                <DialogTitle>Nueva cuenta</DialogTitle>
                <DialogDescription>
                    La persona recibirá un correo para elegir su contraseña.
                    Administradores y supervisores deberán activar la
                    verificación en dos pasos al entrar.
                </DialogDescription>

                <form onSubmit={enviar} className="space-y-4">
                    <div className="grid gap-2">
                        <Label htmlFor="nombre">Nombre completo</Label>
                        <Input
                            id="nombre"
                            value={form.data.nombre}
                            onChange={(e) =>
                                form.setData('nombre', e.target.value)
                            }
                        />
                        <InputError message={form.errors.nombre} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Correo electrónico</Label>
                        <Input
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                        <InputError message={form.errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="rol">Rol</Label>
                        <select
                            id="rol"
                            className={claseSelect}
                            value={form.data.rol}
                            onChange={(e) =>
                                form.setData('rol', e.target.value)
                            }
                        >
                            {roles.map((r) => (
                                <option key={r.valor} value={r.valor}>
                                    {r.etiqueta}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.rol} />
                    </div>

                    {esProfesional && (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="titulo">Título</Label>
                                    <Input
                                        id="titulo"
                                        value={form.data.titulo}
                                        onChange={(e) =>
                                            form.setData(
                                                'titulo',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={form.errors.titulo} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="registro_sis">
                                        Registro SIS
                                    </Label>
                                    <Input
                                        id="registro_sis"
                                        value={form.data.registro_sis}
                                        onChange={(e) =>
                                            form.setData(
                                                'registro_sis',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.registro_sis}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="limite_casos">
                                    Máximo de casos abiertos a la vez
                                </Label>
                                <Input
                                    id="limite_casos"
                                    type="number"
                                    min={1}
                                    max={50}
                                    value={form.data.limite_casos}
                                    onChange={(e) =>
                                        form.setData(
                                            'limite_casos',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.limite_casos}
                                />
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.es_supervisor}
                                    onChange={(e) =>
                                        form.setData(
                                            'es_supervisor',
                                            e.target.checked,
                                        )
                                    }
                                />
                                Es supervisor/a (ve al equipo, reasigna casos y
                                planifica la guardia)
                            </label>
                        </>
                    )}

                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button type="button" variant="secondary">
                                Cancelar
                            </Button>
                        </DialogClose>
                        <Button type="submit" disabled={form.processing}>
                            Crear y enviar invitación
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
