import { ShieldCheck } from 'lucide-react';
import { Fragment } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    POLITICA_FECHA_PORTADA,
    POLITICA_SECCIONES,
    POLITICA_VERSION_PORTADA,
} from '@/lib/politica-privacidad';

/** Convierte «**texto**» en negrita (el texto viene de docs/politica-privacidad.md). */
function Texto({ children }: { children: string }) {
    return children
        .split('**')
        .map((trozo, i) => (
            <Fragment key={i}>
                {i % 2 === 1 ? <strong>{trozo}</strong> : trozo}
            </Fragment>
        ));
}

/** Botón que abre la política de privacidad en una ventana emergente. */
export default function PoliticaPrivacidadModal({
    className,
}: {
    className?: string;
}) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="outline" className={className}>
                    <ShieldCheck /> Política de privacidad
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        Política de privacidad de Bienestapp
                    </DialogTitle>
                    <DialogDescription>
                        Versión {POLITICA_VERSION_PORTADA} ·{' '}
                        {POLITICA_FECHA_PORTADA}. Versión preliminar de la etapa
                        de pruebas, enmarcada en las buenas prácticas legales de
                        Raen Tech.
                    </DialogDescription>
                </DialogHeader>
                <div className="space-y-5 text-sm">
                    {POLITICA_SECCIONES.map((s) => (
                        <section key={s.titulo} className="space-y-2">
                            <h3 className="font-semibold">{s.titulo}</h3>
                            {s.bloques.map((b, i) =>
                                b.tipo === 'p' ? (
                                    <p key={i}>
                                        <Texto>{b.texto}</Texto>
                                    </p>
                                ) : (
                                    <ul
                                        key={i}
                                        className="list-disc space-y-1 pl-5"
                                    >
                                        {b.items.map((item) => (
                                            <li key={item}>
                                                <Texto>{item}</Texto>
                                            </li>
                                        ))}
                                    </ul>
                                ),
                            )}
                        </section>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}
