<?php

namespace Database\Factories;

use App\Enums\EstadoObra;
use App\Models\Cliente;
use App\Models\Obra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Obra>
 */
class ObraFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'direccion' => fake()->streetAddress(),
            'estado' => EstadoObra::Presupuestando,
            'tiempo_estimado_dias' => fake()->numberBetween(5, 120),
            'fecha_alta' => fake()->dateTimeBetween('-6 months', 'now'),
            'anticipo_realizado' => fake()->boolean(),
        ];
    }
}
