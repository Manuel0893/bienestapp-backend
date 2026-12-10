import { Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { CasoAccionDialog } from '@/components/caso-accion-dialog';
import { UsuarioNuevoDialog } from '@/components/usuario-nuevo-dialog';
import type { RolOpcion } from '@/components/usuario-nuevo-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    desactivar,
    index,
    reactivar,
    reenviarInvitacion,
    restablecer2fa,
} from '@/routes/panel/usuarios';
import { otorgar, retirar } from '@/routes/panel/usuarios/supervisor';

type Usuario = {
    id: number;
    nombre: string;
    email: string;
    rol: string;
    rol_etiqueta: string;
    es_supervisor: boolean;
    titulo: string | null;
    registro_sis: string | null;
    activa: boolean;
    dos_factores: boolean;
    soy_yo: boolean;
};

function FilaUsuario({ u }: { u: Usuario }) {
    return (
        <Card className={u.activa ? undefined : 'opacity-70'}>
            <CardHeader className="pb-2">
                <CardTitle className="flex flex-wrap items-center gap-2 text-base">
                    {u.nombre}
                    {u.soy_yo && <Badge variant="outline">tú</Badge>}
                    <Badge variant="secondary">{u.rol_etiqueta}</Badge>
                    {u.es_supervisor && <Badge>Supervisor/a</Badge>}
                    {!u.activa && (
                        <Badge variant="destructive">Desactivada</Badge>
                    )}
                    <Badge variant={u.dos_factores ? 'secondary' : 'outline'}>
                        {u.dos_factores ? '2FA activo' : 'Sin 2FA'}
                    </Badge>
                </CardTitle>
                <p className="text-sm text-muted-foreground">
                    {u.email}
                    {u.titulo ? ` · ${u.titulo}` : ''}
                    {u.registro_sis ? ` · SIS ${u.registro_sis}` : ''}
                </p>
            </CardHeader>

            <CardContent className="flex flex-wrap gap-2">
                {u.rol === 'profesional' &&
                    (u.es_supervisor ? (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.delete(retirar.url(u.id), {
                                    preserveScroll: true,
                                })
                            }
                        >
                            Quitar supervisor
                        </Button>
                    ) : (
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    otorgar.url(u.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Hacer supervisor
                        </Button>
                    ))}

                <Button
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        router.post(
                            reenviarInvitacion.url(u.id),
                            {},
                            { preserveScroll: true },
                        )
                    }
                >
                    Reenviar enlace de contraseña
                </Button>

                {u.dos_factores && (
                    <CasoAccionDialog
                        accion={restablecer2fa.form(u.id)}
                        titulo="Restablecer verificación en dos pasos"
                        descripcion={`Se borra el segundo factor de ${u.nombre}. Tendrá que configurarlo de nuevo al entrar. Queda en la auditoría.`}
                        etiquetaBoton="Restablecer 2FA"
                        etiquetaConfirmar="Restablecer"
                        etiquetaDetalle="Motivo (opcional)"
                    />
                )}

                {u.activa && !u.soy_yo && (
                    <CasoAccionDialog
                        accion={desactivar.form(u.id)}
                        titulo="Desactivar cuenta"
                        descripcion={`${u.nombre} no podrá iniciar sesión y se cerrará su sesión abierta. Su historial se conserva.`}
                        etiquetaBoton="Desactivar"
                        etiquetaConfirmar="Desactivar cuenta"
                        variante="destructive"
                        etiquetaDetalle="Motivo (opcional)"
                    />
                )}

                {!u.activa && (
                    <CasoAccionDialog
                        accion={reactivar.form(u.id)}
                        titulo="Reactivar cuenta"
                        descripcion={`${u.nombre} podrá volver a iniciar sesión.`}
                        etiquetaBoton="Reactivar"
                        etiquetaConfirmar="Reactivar cuenta"
                        etiquetaDetalle="Motivo (opcional)"
                    />
                )}
            </CardContent>
        </Card>
    );
}

export default function UsuariosIndex({
    usuarios,
    roles,
}: {
    usuarios: Usuario[];
    roles: RolOpcion[];
}) {
    // `errors.accion` trae el mensaje cuando una regla impide la acción (p. ej. el último administrador).
    const { errors } = usePage().props as { errors: Record<string, string> };

    return (
        <>
            <Head title="Usuarios" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Usuarios"
                        description="Cuentas del panel. El administrador gestiona las cuentas pero no ve casos ni datos clínicos."
                    />
                    <UsuarioNuevoDialog roles={roles} />
                </div>

                {errors.accion && (
                    <p
                        role="alert"
                        className="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
                    >
                        {errors.accion}
                    </p>
                )}

                <div className="grid gap-3">
                    {usuarios.map((u) => (
                        <FilaUsuario key={u.id} u={u} />
                    ))}
                </div>
            </div>
        </>
    );
}

UsuariosIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
};
