import type { SVGAttributes } from 'react';

/** Marca de Bienestapp: un corazón con una línea de pulso (seguimiento de bienestar). */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path d="M20 36.5 5.2 21.9C1.1 17.8 1.1 11.3 5.2 7.5c3.7-3.4 9.4-3.2 12.9.4L20 10l1.9-2.1c3.5-3.6 9.2-3.8 12.9-.4 4.1 3.8 4.1 10.3 0 14.4L20 36.5Z" />
            <path
                d="M7 20h7l2.5-5 4 10 2.5-5H33"
                fill="none"
                stroke="white"
                strokeWidth="2.2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}
