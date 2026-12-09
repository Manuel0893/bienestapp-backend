import { useEffect, useState } from 'react';

/**
 * `true` si la persona pidió menos movimiento en su sistema (accesibilidad).
 * Las animaciones deben omitirse en ese caso: la información sigue visible, solo quieta.
 */
export function usePrefersReducedMotion(): boolean {
    const [reducido, setReducido] = useState(() =>
        typeof window === 'undefined'
            ? false
            : window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    );

    useEffect(() => {
        const consulta = window.matchMedia('(prefers-reduced-motion: reduce)');
        const alCambiar = () => setReducido(consulta.matches);

        consulta.addEventListener('change', alCambiar);

        return () => consulta.removeEventListener('change', alCambiar);
    }, []);

    return reducido;
}
