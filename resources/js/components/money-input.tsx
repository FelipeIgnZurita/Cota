import { useEffect, useState, type ComponentProps } from 'react';

import { Input } from '@/components/ui/input';

/**
 * Agrupa de a miles con puntos la parte entera: "1000000" -> "1.000.000".
 */
function agruparMiles(entero: string): string {
    return entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

/**
 * Convierte el valor "crudo" (con punto decimal, ej. "1000000.5") al formato
 * argentino que se muestra en pantalla: "1.000.000,5".
 */
function aMostrar(raw: string): string {
    if (raw === '') {
        return '';
    }

    const [entero, decimal] = raw.split('.');

    return decimal !== undefined ? `${agruparMiles(entero)},${decimal}` : agruparMiles(entero);
}

type MoneyInputProps = Omit<ComponentProps<typeof Input>, 'value' | 'onChange' | 'type' | 'inputMode'> & {
    value: string;
    onChange: (raw: string) => void;
};

/**
 * Input de monto que muestra el número con separador de miles mientras se
 * escribe, pero entrega hacia afuera el valor crudo (con punto decimal) listo
 * para enviar al backend.
 */
export function MoneyInput({ value, onChange, ...props }: MoneyInputProps) {
    const [display, setDisplay] = useState<string>(() => aMostrar(value));

    // Si el valor externo se vacía (por ejemplo, un reset del formulario),
    // limpiamos lo que se ve.
    useEffect(() => {
        if (value === '') {
            setDisplay('');
        }
    }, [value]);

    function handleChange(e: React.ChangeEvent<HTMLInputElement>) {
        const soloValido = e.target.value.replace(/[^\d,]/g, '');
        const coma = soloValido.indexOf(',');

        if (coma === -1) {
            setDisplay(agruparMiles(soloValido));
            onChange(soloValido);

            return;
        }

        const entero = soloValido.slice(0, coma).replace(/,/g, '');
        const decimal = soloValido
            .slice(coma + 1)
            .replace(/,/g, '')
            .slice(0, 2);

        setDisplay(`${agruparMiles(entero)},${decimal}`);
        onChange(decimal.length > 0 ? `${entero}.${decimal}` : entero);
    }

    return <Input inputMode="decimal" value={display} onChange={handleChange} {...props} />;
}
