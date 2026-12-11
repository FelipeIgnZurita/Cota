<?php

namespace Database\Factories;

use App\Models\ItemFrecuente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemFrecuente>
 */
class ItemFrecuenteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->words(2, true),
            'unidad' => 'U',
        ];
    }
}
