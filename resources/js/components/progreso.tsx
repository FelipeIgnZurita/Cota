/**
 * Barra de progreso simple (0 a 100).
 */
export function Progreso({ valor, className }: { valor: number; className?: string }) {
    const pct = Math.max(0, Math.min(100, valor));

    return (
        <div className={`bg-muted h-2 w-full overflow-hidden rounded-full ${className ?? ''}`}>
            <div
                className="h-full rounded-full bg-green-500 transition-all"
                style={{ width: `${pct}%` }}
            />
        </div>
    );
}
