<?php

namespace Database\Factories;

use App\Models\MetodoPago;
use App\Models\Viaje;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PagoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'viaje_id' => Viaje::factory()->finalizado(),
            'metodo_pago_id' => MetodoPago::factory(),
            'monto' => fake()->randomFloat(2, 40, 300),
            'estado' => 'aprobado',
            'referencia_transaccion' => 'TX-' . strtoupper(Str::random(12)),
            'pagado_en' => now(),
        ];
    }
}