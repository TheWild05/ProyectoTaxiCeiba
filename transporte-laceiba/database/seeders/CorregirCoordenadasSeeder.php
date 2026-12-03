<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Viaje;
use Database\Factories\PuntosLaCeiba;
use Illuminate\Database\Seeder;

class CorregirCoordenadasSeeder extends Seeder
{
    public function run(): void
    {
        // Solo cambia las coordenadas, el resto de los datos queda igual
        Conductor::all()->each(function ($conductor) {
            $punto = PuntosLaCeiba::uno();
            $conductor->update(['latitud' => $punto[0], 'longitud' => $punto[1]]);
        });

        Viaje::all()->each(function ($viaje) {
            [$origen, $destino] = PuntosLaCeiba::dos();

            $viaje->update([
                'origen_latitud' => $origen[0],
                'origen_longitud' => $origen[1],
                'destino_latitud' => $destino[0],
                'destino_longitud' => $destino[1],
            ]);
        });
    }
}
