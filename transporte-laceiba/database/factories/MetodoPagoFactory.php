<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class MetodoPagoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'usuario_id' => Usuario::factory(),
            'marca' => fake()->randomElement(['Visa', 'Mastercard']),
            'ultimos_cuatro' => fake()->numerify('####'),
            'token_simulado' => fake()->unique()->sha256(), 
            'predeterminada' => false,
        ];
    }
}