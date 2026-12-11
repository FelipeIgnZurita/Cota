<?php

namespace App\Enums;

enum EstadoObra: string
{
    case Presupuestando = 'presupuestando';
    case Presupuestada = 'presupuestada';
    case EnNegociacion = 'en_negociacion';
    case Aceptada = 'aceptada';
    case EnObra = 'en_obra';
    case AjusteDeCuentas = 'ajuste_de_cuentas';
    case Terminada = 'terminada';
    case Rechazada = 'rechazada';
    case Cancelada = 'cancelada';

    /**
     * Estados a los que esta obra puede pasar directamente.
     *
     * @return list<self>
     */
    public function transicionesPermitidas(): array
    {
        return match ($this) {
            self::Presupuestando => [self::Presupuestada],
            self::Presupuestada => [self::EnNegociacion, self::Aceptada, self::Rechazada],
            self::EnNegociacion => [self::Presupuestada, self::Rechazada],
            self::Aceptada => [self::EnObra],
            self::EnObra => [self::AjusteDeCuentas, self::Cancelada],
            self::AjusteDeCuentas => [self::Terminada],
            self::Cancelada => [self::EnNegociacion],
            self::Terminada, self::Rechazada => [],
        };
    }

    /**
     * Indica si se puede pasar de este estado al dado.
     */
    public function puedeTransicionarA(self $destino): bool
    {
        return in_array($destino, $this->transicionesPermitidas(), strict: true);
    }

    /**
     * Indica si en una obra en este estado se pueden registrar movimientos.
     *
     * Recién desde En obra (y mientras se saldan las cuentas). El anticipo
     * se cobra al pasar a En obra.
     */
    public function permiteMovimientos(): bool
    {
        return in_array($this, [self::EnObra, self::AjusteDeCuentas], strict: true);
    }

    /**
     * Etiqueta para mostrar en la interfaz.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Presupuestando => 'Presupuestando',
            self::Presupuestada => 'Presupuestada',
            self::EnNegociacion => 'En negociación',
            self::Aceptada => 'Aceptada',
            self::EnObra => 'En obra',
            self::AjusteDeCuentas => 'Ajuste de cuentas',
            self::Terminada => 'Terminada',
            self::Rechazada => 'Rechazada',
            self::Cancelada => 'Cancelada',
        };
    }
}
