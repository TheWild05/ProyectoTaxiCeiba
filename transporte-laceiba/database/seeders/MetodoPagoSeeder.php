<?php

namespace Database\Seeders;

use App\Models\MetodoPago;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class MetodoPagoSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::where('rol', 'pasajero')->each(function ($usuario) {
            MetodoPago::factory()->create([
                'usuario_id' => $usuario->id,
                'predeterminada' => true,
            ]);
        });
    }
}