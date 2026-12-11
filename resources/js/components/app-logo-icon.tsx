import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            {/* Símbolo de cota de nivel: triángulo apoyado sobre una línea. */}
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M4 5h16a1 1 0 0 1 0 2H4a1 1 0 0 1 0-2Zm8 15.25a1 1 0 0 1-.86-.49l-5.2-8.76A1 1 0 0 1 6.8 9.5h10.4a1 1 0 0 1 .86 1.5l-5.2 8.76a1 1 0 0 1-.86.49Z"
            />
        </svg>
    );
}
