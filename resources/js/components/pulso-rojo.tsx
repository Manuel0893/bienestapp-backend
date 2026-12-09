import { animate } from 'animejs';
import { useEffect, useRef } from 'react';
import type { ReactNode, RefObject } from 'react';
import { usePrefersReducedMotion } from '@/hooks/use-prefers-reduced-motion';

/** Rojo del tema (`destructive`) en formato rgb para poder animar su transparencia. */
const ROJO = '220, 38, 38';

/**
 * Hace "latir" un elemento: un halo rojo que se expande y se desvanece, en bucle.
 * Es la señal visual de un caso rojo. No hace nada si `activo` es falso o si la persona
 * pidió menos movimiento. `modo: 'fondo'` anima el color de fondo (útil en filas de tabla,
 * donde la sombra no se ve bien).
 */
export function usePulsoRojo(
    ref: RefObject<HTMLElement | null>,
    activo: boolean,
    modo: 'sombra' | 'fondo' = 'sombra',
): void {
    const reducido = usePrefersReducedMotion();

    useEffect(() => {
        const elemento = ref.current;

        if (!activo || reducido || elemento === null) {
            return;
        }

        const animacion = animate(elemento, {
            ...(modo === 'sombra'
                ? {
                      boxShadow: [
                          `0 0 0 0 rgba(${ROJO}, 0.55)`,
                          `0 0 0 8px rgba(${ROJO}, 0)`,
                      ],
                  }
                : {
                      backgroundColor: [
                          `rgba(${ROJO}, 0.14)`,
                          `rgba(${ROJO}, 0)`,
                      ],
                  }),
            duration: 1800,
            ease: 'outQuad',
            loop: true,
        });

        // Al desmontar o cambiar, se detiene y se devuelven los estilos originales.
        return () => {
            animacion.revert();
        };
    }, [ref, activo, reducido, modo]);
}

/** Contenedor que late en rojo mientras `activo` es verdadero. */
export function PulsoRojo({
    activo,
    className,
    children,
}: {
    activo: boolean;
    className?: string;
    children: ReactNode;
}) {
    const ref = useRef<HTMLDivElement>(null);

    usePulsoRojo(ref, activo);

    return (
        <div ref={ref} className={className}>
            {children}
        </div>
    );
}

/** Fila de tabla que late en rojo (con fondo) mientras `activo` es verdadero. */
export function FilaPulsoRojo({
    activo,
    className,
    children,
}: {
    activo: boolean;
    className?: string;
    children: ReactNode;
}) {
    const ref = useRef<HTMLTableRowElement>(null);

    usePulsoRojo(ref, activo, 'fondo');

    return (
        <tr ref={ref} className={className}>
            {children}
        </tr>
    );
}
