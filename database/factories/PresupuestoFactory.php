<?php

namespace Database\Factories;

use App\Enums\EstadoPresupuesto;
use App\Models\Obra;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presupuesto>
 */
class PresupuestoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'obra_id' => Obra::factory(),
            'numero' => fake()->unique()->numberBetween(1000, 999999),
            'version' => 1,
            'vigente' => true,
            'estado' => EstadoPresupuesto::Borrador,
            'fecha' => fake()->dateTimeBetween('-3 months', 'now'),
            'porc_beneficio' => 20,
            'porc_anticipo' => 50,
            'con_iva' => false,
            'validez_dias' => 10,
            'notas' => null,
            'modificado_por' => User::factory(),
            'modificado_en' => now(),
        ];
    }
}
