<?php

namespace Database\Seeders;

use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Viaje;
use Illuminate\Database\Seeder;

class PagoSeeder extends Seeder
{
    public function run(): void
    {
       
        Viaje::where('estado', 'finalizado')->each(function ($viaje) {
            $metodo = MetodoPago::where('usuario_id', $viaje->pasajero_id)->first();

            Pago::factory()->create([
                'viaje_id' => $viaje->id,
                'metodo_pago_id' => $metodo->id,
                'monto' => $viaje->precio,
                'pagado_en' => $viaje->finalizado_en,
            ]);
        });
    }
}