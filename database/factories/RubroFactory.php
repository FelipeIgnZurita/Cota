<?php

namespace Database\Factories;

use App\Models\Presupuesto;
use App\Models\Rubro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rubro>
 */
class RubroFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'presupuesto_id' => Presupuesto::factory(),
            'orden' => 1,
            'nombre' => fake()->words(2, true),
            'descripcion' => fake()->sentence(),
        ];
    }
}
