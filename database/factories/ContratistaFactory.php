<?php

namespace Database\Factories;

use App\Models\Contratista;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contratista>
 */
class ContratistaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
        ];
    }
}
