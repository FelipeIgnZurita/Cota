const pesosFormatter = new Intl.NumberFormat('es-AR', {
    style: 'currency',
    currency: 'ARS',
    minimumFractionDigits: 2,
});

/**
 * Formatea un monto en pesos argentinos: 1234.5 -> "$ 1.234,50".
 */
export function formatPesos(value: number | string): string {
    const n = typeof value === 'string' ? Number(value) : value;

    return pesosFormatter.format(Number.isFinite(n) ? n : 0);
}

/**
 * Formatea una fecha ISO ('YYYY-MM-DD') al formato argentino 'dd/mm/aaaa'.
 * Se parte el string para no depender de la zona horaria.
 */
export function formatFecha(iso: string): string {
    const [year, month, day] = iso.split('-');

    if (!year || !month || !day) {
        return iso;
    }

    return `${day}/${month}/${year}`;
}
