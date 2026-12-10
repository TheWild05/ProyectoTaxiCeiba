<?php

namespace Database\Factories;

use App\Models\Usuario;
use App\Models\Viaje;
use Illuminate\Database\Eloquent\Factories\Factory;

class CalificacionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'viaje_id' => Viaje::factory()->finalizado(),
            'calificador_id' => Usuario::factory(),
            'calificado_id' => Usuario::factory(),
            // Hay mas notas altas que bajas
            'puntuacion' => fake()->randomElement([5, 5, 5, 4, 4, 3, 2, 1]),
            'comentario' => null,
        ];
    }
}
