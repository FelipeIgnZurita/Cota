<?php

namespace Database\Factories;

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\Rubro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rubro_id' => Rubro::factory(),
            'item_frecuente_id' => null,
            'contratista_id' => null,
            'tipo' => fake()->randomElement(TipoItem::cases()),
            'descripcion' => fake()->sentence(3),
            'unidad' => 'U',
            'cantidad' => fake()->numberBetween(1, 10),
            'precio_unitario' => fake()->numberBetween(1000, 500000),
            'bonificado' => false,
        ];
    }
}
