<?php

namespace App\Enums;

enum TipoMovimiento: string
{
    case Cobro = 'cobro';
    case Pago = 'pago';

    /**
     * Etiqueta para mostrar en la interfaz.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Cobro => 'Cobro',
            self::Pago => 'Pago',
        };
    }
}
