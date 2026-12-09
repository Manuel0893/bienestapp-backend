import { router } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatearFecha } from '@/lib/fechas';
import { revision } from '@/routes/panel/orientaciones';
import type { OrientacionIa } from '@/types';

/**
 * Orientación de apoyo de la IA: información clave sobre lo que respondió la persona.
 * No es un diagnóstico; el profesional asignado la confirma o la descarta. Si sugiere un nivel
 * más grave que el del caso, solo avisa: reclasificar lo decide el profesional con las acciones del caso.
 */
export function CasoOrientacionIa({
    orientaciones,
    puedeRevisar,
}: {
    orientaciones: OrientacionIa[];
    puedeRevisar: boolean;
}) {
    function revisar(id: number, decision: 'confirmada' | 'descartada') {
        router.post(revision.url(id), { decision }, { preserveScroll: true });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Sparkles className="size-5" />
                    Orientación de apoyo (IA)
                </CardTitle>
                <CardDescription>
                    Generada por IA a partir de las respuestas de la persona. No
                    es un diagnóstico: confírmala o descártala según tu criterio
                    profesional.
                </CardDescription>
            </CardHeader>

            <CardContent className="space-y-4">
                {orientaciones.map((o) => (
                    <div
                        key={o.id}
                        className="space-y-2 rounded-lg border p-3 text-sm"
                    >
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="secondary">
                                Sugiere: {o.nivel_sugerido_etiqueta}
                            </Badge>
                            {o.sugiere_subir && (
                                <Badge variant="destructive">
                                    Más grave que el nivel del caso
                                </Badge>
                            )}
                            <span className="text-xs text-muted-foreground">
                                {formatearFecha(o.creado_at)}
                            </span>
                        </div>

                        <p>{o.resumen}</p>

                        {o.senales.length > 0 && (
                            <ul className="list-inside list-disc text-muted-foreground">
                                {o.senales.map((senal) => (
                                    <li key={senal}>{senal}</li>
                                ))}
                            </ul>
                        )}

                        {o.estado_revision === 'pendiente' ? (
                            puedeRevisar && (
                                <div className="flex gap-2 pt-1">
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            revisar(o.id, 'confirmada')
                                        }
                                    >
                                        Confirmar
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            revisar(o.id, 'descartada')
                                        }
                                    >
                                        Descartar
                                    </Button>
                                </div>
                            )
                        ) : (
                            <p className="text-xs text-muted-foreground">
                                {o.estado_revision_etiqueta}
                                {o.revisada_por ? ` · ${o.revisada_por}` : ''}
                            </p>
                        )}
                    </div>
                ))}
            </CardContent>
        </Card>
    );
}
