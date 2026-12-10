<?php

namespace Database\Factories;

use App\Models\Usuario;
use App\Models\Viaje;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReclamoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'viaje_id' => Viaje::factory()->finalizado(),
            'usuario_id' => Usuario::factory(),
            'tipo' => fake()->randomElement(['cobro_incorrecto', 'conducta', 'seguridad', 'otro']),
            'descripcion' => fake()->randomElement([
                'Me cobraron más de lo que marcaba la aplicación.',
                'El conductor tomó una ruta más larga de lo necesario.',
                'El conductor fue grosero durante el viaje.',
                'Me sentí inseguro por la forma de manejar.',
                'El viaje terminó lejos del destino que puse.',
            ]),
            'estado' => 'abierto',
        ];
    }
}
