/**
 * Configuración de presentación de los estados de una obra.
 * Las claves coinciden con los valores del enum PHP `App\Enums\EstadoObra`.
 */
export const ESTADO_OBRA: Record<string, { label: string; className: string }> = {
    presupuestando: { label: 'Presupuestando', className: 'bg-slate-500/15 text-slate-700 dark:text-slate-300' },
    presupuestada: { label: 'Presupuestada', className: 'bg-amber-500/15 text-amber-700 dark:text-amber-400' },
    en_negociacion: { label: 'En negociación', className: 'bg-blue-500/15 text-blue-700 dark:text-blue-400' },
    aceptada: { label: 'Aceptada', className: 'bg-teal-500/15 text-teal-700 dark:text-teal-400' },
    en_obra: { label: 'En obra', className: 'bg-yellow-500/15 text-yellow-700 dark:text-yellow-400' },
    ajuste_de_cuentas: { label: 'Ajuste de cuentas', className: 'bg-violet-500/15 text-violet-700 dark:text-violet-400' },
    terminada: { label: 'Terminada', className: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' },
    rechazada: { label: 'Rechazada', className: 'bg-red-500/15 text-red-700 dark:text-red-400' },
    cancelada: { label: 'Cancelada', className: 'bg-red-500/15 text-red-700 dark:text-red-400' },
};

export function estadoObra(valor: string): { label: string; className: string } {
    return ESTADO_OBRA[valor] ?? { label: valor, className: 'bg-muted text-muted-foreground' };
}
