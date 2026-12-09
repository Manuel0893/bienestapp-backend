import { animate } from 'animejs';
import { useEffect, useRef, useState } from 'react';
import { usePrefersReducedMotion } from '@/hooks/use-prefers-reduced-motion';

/**
 * Número que "cuenta" hasta su valor cuando cambia (monitoreo: se nota que el dato se actualizó).
 * Es sobrio: sin color ni destello. Con menos movimiento, muestra el valor directo.
 */
export function NumeroAnimado({ valor }: { valor: number }) {
    const reducido = usePrefersReducedMotion();
    const [mostrado, setMostrado] = useState(reducido ? valor : 0);
    // Valor desde el que arranca la siguiente animación (el que se veía hasta ahora).
    const actual = useRef(mostrado);

    useEffect(() => {
        if (reducido) {
            actual.current = valor;
            setMostrado(valor);

            return;
        }

        const estado = { n: actual.current };
        const animacion = animate(estado, {
            n: valor,
            duration: 700,
            ease: 'outCubic',
            onUpdate: () => {
                actual.current = estado.n;
                setMostrado(Math.round(estado.n));
            },
        });

        return () => {
            animacion.pause();
        };
    }, [valor, reducido]);

    return <>{mostrado}</>;
}
