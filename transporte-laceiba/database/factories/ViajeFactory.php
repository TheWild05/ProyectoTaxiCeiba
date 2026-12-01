<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ViajeFactory extends Factory
{
    public function definition(): array
    {
        $km = fake()->randomFloat(2, 1, 15);

        return [
            'pasajero_id' => Usuario::factory(),
            'conductor_id' => null,
            'vehiculo_id' => null,
            'origen_texto' => fake()->streetAddress() . ', La Ceiba',
            'origen_latitud' => fake()->randomFloat(7, 15.74, 15.80),
            'origen_longitud' => fake()->randomFloat(7, -86.85, -86.76),
            'destino_texto' => fake()->streetAddress() . ', La Ceiba',
            'destino_latitud' => fake()->randomFloat(7, 15.74, 15.80),
            'destino_longitud' => fake()->randomFloat(7, -86.85, -86.76),
            'distancia_km' => $km,
            'estado' => 'solicitado',
            'precio' => round($km * 18, 2),
        ];
    }

    public function finalizado(): static
    {
        return $this->state(function (array $attrs) {
            $inicio = Carbon::instance(fake()->dateTimeBetween('-60 days', '-1 day'));

            return [
                'estado' => 'finalizado',
                'comision_plataforma' => round($attrs['precio'] * 0.15, 2),
                'ganancia_conductor' => round($attrs['precio'] * 0.85, 2),
                'token_seguimiento' => Str::random(40),
                'aceptado_en' => $inicio,
                'llegada_en' => $inicio->copy()->addMinutes(5),
                'iniciado_en' => $inicio->copy()->addMinutes(8),
                'finalizado_en' => $inicio->copy()->addMinutes(8 + rand(10, 30)),
            ];
        });
    }

    public function cancelado(): static
    {
        return $this->state(fn () => [
            'estado' => 'cancelado',
            'cancelado_en' => now()->subDays(rand(1, 30)),
            'cancelado_por' => fake()->randomElement(['pasajero', 'sistema']),
        ]);
    }
}