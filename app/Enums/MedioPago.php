<?php

namespace App\Enums;

enum MedioPago: string
{
    case Transferencia = 'transferencia';
    case Efectivo = 'efectivo';

    /**
     * Etiqueta para mostrar en la interfaz.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Transferencia => 'Transferencia',
            self::Efectivo => 'Efectivo',
        };
    }
}
