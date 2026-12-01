<?php

namespace Database\Factories;

use App\Models\Conductor;
use Illuminate\Database\Eloquent\Factories\Factory;

class RetiroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'conductor_id' => Conductor::factory(),
            'monto' => fake()->randomFloat(2, 200, 2000),
            'estado' => fake()->randomElement(['pendiente', 'aprobado', 'pagado', 'rechazado']),
        ];
    }
}