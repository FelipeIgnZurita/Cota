<?php

namespace Database\Factories;

use App\Enums\MedioPago;
use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use App\Models\Obra;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movimiento>
 */
class MovimientoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obra_id' => Obra::factory(),
            'socio_id' => User::factory(),
            'tipo' => fake()->randomElement(TipoMovimiento::cases()),
            'fecha' => fake()->dateTimeBetween('-3 months', 'now'),
            'monto' => fake()->numberBetween(10_000, 5_000_000),
            'medio' => fake()->randomElement(MedioPago::cases()),
            'concepto' => fake()->sentence(3),
            'detalle' => null,
            'es_adelanto' => false,
        ];
    }

    /**
     * Un cobro.
     */
    public function cobro(): static
    {
        return $this->state(fn (array $attributes) => ['tipo' => TipoMovimiento::Cobro]);
    }

    /**
     * Un pago.
     */
    public function pago(): static
    {
        return $this->state(fn (array $attributes) => ['tipo' => TipoMovimiento::Pago]);
    }
}
