<?php

namespace Database\Factories;

use App\Models\Aprobacion;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aprobacion>
 */
class AprobacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'presupuesto_id' => Presupuesto::factory(),
            'socio_id' => User::factory(),
            'fecha' => now(),
        ];
    }
}
