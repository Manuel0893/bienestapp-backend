import { Form, Link } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatearFecha } from '@/lib/fechas';
import { index as casosIndex } from '@/routes/panel/casos';
import { destroy, store } from '@/routes/panel/acceso-excepcional';

export type AccesoExcepcional = {
    /** Fecha en que vence el acceso vigente; null si no hay uno abierto. */
    vence_at: string | null;
    /** Minutos que dura un acceso nuevo. */
    minutos: number;
};

/**
 * Solo para administradores. Por defecto no ven casos: pueden abrir un acceso de solo lectura
 * indicando un motivo. Dura poco tiempo y cada paso queda en la auditoría.
 */
export function AccesoExcepcionalCard({
    acceso,
}: {
    acceso: AccesoExcepcional;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <ShieldAlert className="size-5 text-amber-600" />
                    Acceso excepcional a casos
                </CardTitle>
                <CardDescription>
                    Solo lectura, por {acceso.minutos} minutos y con motivo. Se
                    registra en la auditoría cuándo lo abres y cada caso que
                    consultas. Las notas, las llamadas y la identidad siguen
                    reservadas al profesional asignado.
                </CardDescription>
            </CardHeader>

            <CardContent>
                {acceso.vence_at ? (
                    <div className="flex flex-wrap items-center gap-3">
                        <p className="text-sm">
                            Acceso vigente hasta{' '}
                            <strong>{formatearFecha(acceso.vence_at)}</strong>.
                        </p>
                        <Button asChild>
                            <Link href={casosIndex()}>Ver casos</Link>
                        </Button>
                        <Form {...destroy.form()}>
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                >
                                    Terminar acceso
                                </Button>
                            )}
                        </Form>
                    </div>
                ) : (
                    <Form {...store.form()} className="space-y-3">
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="motivo">
                                        Motivo del acceso
                                    </Label>
                                    <Textarea
                                        id="motivo"
                                        name="motivo"
                                        rows={3}
                                        maxLength={500}
                                        required
                                        placeholder="Por ejemplo: revisión pedida por la institución de prevención por un reclamo del caso…"
                                    />
                                    <InputError message={errors.motivo} />
                                </div>
                                <Button type="submit" disabled={processing}>
                                    Abrir acceso
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </CardContent>
        </Card>
    );
}
