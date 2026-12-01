<?php

namespace Database\Factories;

use App\Models\Conductor;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehiculoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'conductor_id' => Conductor::factory(),
            'marca' => fake()->randomElement(['Toyota', 'Honda', 'Nissan', 'Hyundai', 'Kia', 'Suzuki']),
            'modelo' => fake()->randomElement(['Corolla', 'Civic', 'Sentra', 'Accent', 'Rio', 'Swift']),
            'anio' => fake()->numberBetween(2008, 2024),
            'color' => fake()->randomElement(['Blanco', 'Negro', 'Gris', 'Rojo', 'Azul', 'Plateado']),
            'placa' => strtoupper(fake()->unique()->bothify('H?? ####')),
            'foto_vehiculo' => 'vehiculos/' . fake()->uuid() . '.jpg',
            'foto_placa' => 'placas/' . fake()->uuid() . '.jpg',
            'activo' => true,
        ];
    }
}