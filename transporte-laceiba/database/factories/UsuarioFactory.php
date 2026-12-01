<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UsuarioFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->unique()->numerify('9#######'),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => 'pasajero',
            'estado' => 'activo',
            'verificado_en' => now(),
        ];
    }

    public function conductor(): static
    {
        return $this->state(fn () => ['rol' => 'conductor']);
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['rol' => 'administrador']);
    }

    public function bloqueado(): static
    {
        return $this->state(fn () => ['estado' => 'bloqueado']);
    }

}
