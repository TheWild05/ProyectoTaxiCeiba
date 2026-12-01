<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConductorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'usuario_id' => Usuario::factory()->conductor(),
            'dni_archivo' => 'documentos/dni_' . fake()->uuid() . '.jpg',
            'licencia_archivo' => 'documentos/licencia_' . fake()->uuid() . '.jpg',
            'tarjeta_circulacion_archivo' => 'documentos/tarjeta_' . fake()->uuid() . '.jpg',
            'estado_aprobacion' => 'aprobado',
            'disponible' => true,
            
            'latitud' => fake()->randomFloat(7, 15.74, 15.80),
            'longitud' => fake()->randomFloat(7, -86.85, -86.76),
            'ubicacion_actualizada_en' => now(),
            'banco' => fake()->randomElement(['Banpaís', 'Atlántida', 'Ficohsa', 'BAC', 'Occidente']),
            'numero_cuenta' => fake()->numerify('############'),
            'titular_cuenta' => fake()->name(),
        ];
    }
}