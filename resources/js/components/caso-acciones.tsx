import { Form, usePage } from '@inertiajs/react';
import AlertError from '@/components/alert-error';
import { CasoAccionDialog } from '@/components/caso-accion-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    cerrar,
    derivar,
    devolver,
    habilitarAyuda,
    reabrir,
    reasignar,
    reclasificar,
    seguimiento,
    tomar,
} from '@/routes/panel/casos';
import type { Candidato, Caso, Destino } from '@/types';

const claseSelect =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Botones de acción del caso. Qué se muestra lo decide el servidor
 * (`puede_tomar` y `puede_gestionar` salen de CasoPolicy); aquí solo se dibuja.
 */
export function CasoAcciones({
    caso,
    destinos,
    candidatos,
    ayudaHoras,
}: {
    caso: Caso;
    destinos: Destino[];
    candidatos: Candidato[];
    ayudaHoras: number[];
}) {
    const { errors } = usePage().props;

    if (
        !caso.puede_tomar &&
        !caso.puede_gestionar &&
        !caso.puede_reabrir &&
        !caso.puede_reasignar
    ) {
        return null;
    }

    const nuevoNivel = caso.nivel === 'rojo' ? 'amarillo' : 'rojo';
    const errorAccion = (errors as Record<string, string | undefined>).accion;

    return (
        <div className="space-y-3">
            {errorAccion && (
                <AlertError
                    title="No se pudo completar la acción"
                    errors={[errorAccion]}
                />
            )}

            <div className="flex flex-wrap gap-2">
                {caso.puede_tomar && (
                    <Form
                        {...tomar.form(caso.id)}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <Button type="submit" disabled={processing}>
                                Tomar caso
                            </Button>
                        )}
                    </Form>
                )}

                {caso.puede_reabrir && (
                    <CasoAccionDialog
                        accion={reabrir.form(caso.id)}
                        titulo="Reabrir caso"
                        descripcion="El caso volverá a la bandeja, sin asignar, para que otro profesional lo tome. Quedará registrado en la línea de tiempo."
                        etiquetaBoton="Reabrir caso"
                        etiquetaConfirmar="Reabrir caso"
                        variante="default"
                    />
                )}

                {caso.puede_reasignar && candidatos.length > 0 && (
                    <CasoAccionDialog
                        accion={reasignar.form(caso.id)}
                        titulo="Reasignar caso"
                        descripcion="Pasa el caso a otro profesional. Solo se puede si tiene cupo."
                        etiquetaBoton="Reasignar"
                        etiquetaConfirmar="Reasignar caso"
                        campos={(errores) => (
                            <div className="grid gap-2">
                                <Label htmlFor="profesional_id">
                                    Profesional
                                </Label>
                                <select
                                    id="profesional_id"
                                    name="profesional_id"
                                    required
                                    defaultValue=""
                                    className={claseSelect}
                                >
                                    <option value="" disabled>
                                        Elige un profesional…
                                    </option>
                                    {candidatos.map((c) => (
                                        <option
                                            key={c.id}
                                            value={c.id}
                                            disabled={c.abiertos >= c.limite}
                                        >
                                            {c.nombre} ({c.abiertos}/{c.limite}
                                            {c.abiertos >= c.limite
                                                ? ', sin cupo'
                                                : ''}
                                            )
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errores.profesional_id} />
                            </div>
                        )}
                    />
                )}

                {caso.puede_gestionar && (
                    <>
                        {destinos.length > 0 && (
                            <CasoAccionDialog
                                accion={derivar.form(caso.id)}
                                titulo="Derivar caso"
                                descripcion="Elige a dónde se deriva a esta persona. Quedará registrado en la línea de tiempo."
                                etiquetaBoton="Derivar"
                                etiquetaConfirmar="Derivar caso"
                                variante="default"
                                campos={(errores) => (
                                    <div className="grid gap-2">
                                        <Label htmlFor="destino_id">
                                            Destino
                                        </Label>
                                        <select
                                            id="destino_id"
                                            name="destino_id"
                                            required
                                            defaultValue=""
                                            className={claseSelect}
                                        >
                                            <option value="" disabled>
                                                Elige un destino…
                                            </option>
                                            {destinos.map((destino) => (
                                                <option
                                                    key={destino.id}
                                                    value={destino.id}
                                                >
                                                    {destino.nombre}
                                                    {destino.telefono
                                                        ? ` (${destino.telefono})`
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errores.destino_id}
                                        />
                                    </div>
                                )}
                            />
                        )}

                        {caso.puede_iniciar_seguimiento && (
                            <CasoAccionDialog
                                accion={seguimiento.form(caso.id)}
                                titulo="Iniciar seguimiento"
                                descripcion="El caso pasará a «en seguimiento». Quedará registrado en la línea de tiempo."
                                etiquetaBoton="Iniciar seguimiento"
                                etiquetaConfirmar="Iniciar seguimiento"
                                variante="default"
                            />
                        )}

                        <CasoAccionDialog
                            accion={reclasificar.form(caso.id)}
                            titulo={`Reclasificar a ${nuevoNivel}`}
                            descripcion={`El caso pasará de ${caso.nivel} a ${nuevoNivel}.`}
                            etiquetaBoton={`Pasar a ${nuevoNivel}`}
                            etiquetaConfirmar="Reclasificar"
                            campos={(errores) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="nivel"
                                        value={nuevoNivel}
                                    />
                                    <InputError message={errores.nivel} />
                                </>
                            )}
                        />

                        {caso.puede_habilitar_ayuda &&
                            ayudaHoras.length > 0 && (
                                <CasoAccionDialog
                                    accion={habilitarAyuda.form(caso.id)}
                                    titulo="Habilitar botón de ayuda"
                                    descripcion="La persona podrá usar el botón de ayuda de la app aunque esté fuera de su jornada laboral. Quedará registrado en la línea de tiempo."
                                    etiquetaBoton="Habilitar ayuda"
                                    etiquetaConfirmar="Habilitar ayuda"
                                    variante="default"
                                    campos={(errores) => (
                                        <div className="grid gap-2">
                                            <Label htmlFor="horas">
                                                Duración
                                            </Label>
                                            <select
                                                id="horas"
                                                name="horas"
                                                required
                                                defaultValue={ayudaHoras[0]}
                                                className={claseSelect}
                                            >
                                                {ayudaHoras.map((h) => (
                                                    <option key={h} value={h}>
                                                        {h} horas
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errores.horas}
                                            />
                                        </div>
                                    )}
                                />
                            )}

                        <CasoAccionDialog
                            accion={devolver.form(caso.id)}
                            titulo="Devolver a la bandeja"
                            descripcion="El caso quedará sin asignar para que otro profesional pueda tomarlo."
                            etiquetaBoton="Devolver"
                            etiquetaConfirmar="Devolver caso"
                        />

                        <CasoAccionDialog
                            accion={cerrar.form(caso.id)}
                            titulo="Cerrar caso"
                            descripcion="Un caso cerrado ya no se puede modificar ni agregarle notas."
                            etiquetaBoton="Cerrar caso"
                            etiquetaConfirmar="Cerrar caso"
                            variante="destructive"
                        />
                    </>
                )}
            </div>
        </div>
    );
}
