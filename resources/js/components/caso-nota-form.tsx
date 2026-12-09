import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { store } from '@/routes/panel/casos/notas';

/** Formulario para escribir una nota clínica. Se limpia solo al guardarse. */
export function CasoNotaForm({ casoId }: { casoId: number }) {
    return (
        <Form
            {...store.form(casoId)}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="space-y-3"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="contenido">Nueva nota</Label>
                        <Textarea
                            id="contenido"
                            name="contenido"
                            rows={3}
                            maxLength={5000}
                            placeholder="Escribe una nota clínica…"
                        />
                        <InputError message={errors.contenido} />
                    </div>
                    <Button type="submit" size="sm" disabled={processing}>
                        Guardar nota
                    </Button>
                </>
            )}
        </Form>
    );
}
