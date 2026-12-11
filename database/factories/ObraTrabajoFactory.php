<?php

namespace Database\Factories;

use App\Models\Obra;
use App\Models\ObraTrabajo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ObraTrabajo>
 */
class ObraTrabajoFactory extends Factory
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
            'nombre' => fake()->randomElement(['Pintura', 'Mampostería', 'Impermeabilización']),
            'superficie_m2' => fake()->optional()->numberBetween(10, 300),
        ];
    }
}
