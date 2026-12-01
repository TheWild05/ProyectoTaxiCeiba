<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Usuario;
use App\Models\Viaje;
use Illuminate\Database\Seeder;

class ViajeSeeder extends Seeder
{
    public function run(): void
    {
        $conductores = Conductor::with('vehiculos')->where('estado_aprobacion', 'aprobado')->get();
        $pasajeros = Usuario::where('rol', 'pasajero')->get();

    
        Viaje::factory()->count(40)->finalizado()->state(function () use ($conductores, $pasajeros) {
            $conductor = $conductores->random();

            return [
                'pasajero_id' => $pasajeros->random()->id,
                'conductor_id' => $conductor->id,
                'vehiculo_id' => $conductor->vehiculos->first()->id,
            ];
        })->create();

        // Cancelados
        Viaje::factory()->count(5)->cancelado()->state(fn () => [
            'pasajero_id' => $pasajeros->random()->id,
        ])->create();

        // recien solitcitado
        Viaje::factory()->count(3)->state(fn () => [
            'pasajero_id' => $pasajeros->random()->id,
        ])->create();
    }
}