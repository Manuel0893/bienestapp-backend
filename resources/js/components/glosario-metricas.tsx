import { FAMILIAS, GLOSARIO } from '@/lib/glosario-metricas';
import type { MetricaPiloto } from '@/types';

/** Explica qué significan las letras U, R y E. Siempre visible, también al imprimir. */
export function GuiaDeLetras() {
    return (
        <div className="grid gap-3 md:grid-cols-3">
            {FAMILIAS.map((f) => (
                <div
                    key={f.letra}
                    className="rounded-lg border border-border p-3 text-sm"
                >
                    <p className="font-semibold">
                        <span className="mr-2 rounded bg-muted px-2 py-0.5">
                            {f.letra}
                        </span>
                        {f.nombre}
                    </p>
                    <p className="mt-1 text-xs font-medium text-muted-foreground">
                        {f.pregunta}
                    </p>
                    <p className="mt-1 text-muted-foreground">
                        {f.explicacion}
                    </p>
                </div>
            ))}
        </div>
    );
}

/** Desplegable «¿Qué significa?» para una tarjeta de métrica (se oculta al imprimir). */
export function AyudaMetrica({ m }: { m: MetricaPiloto }) {
    const d = GLOSARIO[m.id];

    if (!d) {
        return null;
    }

    return (
        <details className="mt-2 rounded border border-border px-2 py-1 text-sm print:hidden">
            <summary className="cursor-pointer font-medium">
                ¿Qué significa?
            </summary>
            <dl className="mt-2 space-y-2">
                <div>
                    <dt className="font-medium">Qué mide</dt>
                    <dd>{d.queMide}</dd>
                </div>
                {m.formula && (
                    <div>
                        <dt className="font-medium">Fórmula</dt>
                        <dd>{m.formula}</dd>
                    </div>
                )}
                <div>
                    <dt className="font-medium">Para qué sirve</dt>
                    <dd>{d.paraQue}</dd>
                </div>
                <div>
                    <dt className="font-medium">Referencia</dt>
                    <dd>
                        {d.referencia} · plan: docs/plan-evaluacion-piloto.md
                    </dd>
                </div>
            </dl>
        </details>
    );
}
