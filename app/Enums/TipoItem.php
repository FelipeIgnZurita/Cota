<?php

namespace App\Enums;

enum TipoItem: string
{
    case Material = 'material';
    case ManoObra = 'mano_obra';

    /**
     * Etiqueta para mostrar en la interfaz.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Material => 'Material',
            self::ManoObra => 'Mano de obra',
        };
    }
}
