import type { SVGAttributes } from 'react';

/**
 * Logo de Cota: una "C" roja acotada por una línea de cota negra
 * (línea de medida con flechas), como en un plano. Pensado para ir
 * sobre un fondo blanco (ver AppLogo). Colores fijos de marca.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            {/* La "C" roja */}
            <path
                d="M18.6 7.1A6.6 6.6 0 1 0 18.6 16.9"
                fill="none"
                stroke="#DC2626"
                strokeWidth={3}
                strokeLinecap="round"
            />
            {/* Cota (línea de medida) negra, un poco más gruesa */}
            <g stroke="#111827" strokeWidth={1.7} strokeLinecap="round">
                <path d="M4 7V17" />
                <path d="M4 5.4H8.2" />
                <path d="M4 18.6H8.2" />
            </g>
            <path d="M4 4.6 2.7 6.6H5.3Z" fill="#111827" />
            <path d="M4 19.4 2.7 17.4H5.3Z" fill="#111827" />
        </svg>
    );
}
