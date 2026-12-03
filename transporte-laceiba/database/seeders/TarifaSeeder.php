<?php

namespace Database\Seeders;

use App\Models\Tarifa;
use Illuminate\Database\Seeder;

class TarifaSeeder extends Seeder
{
    public function run(): void
    {
        Tarifa::firstOrCreate(
            ['nombre' => 'Tarifa estándar'],
            [
                'precio_por_km' => 18,
                'comision_porcentaje' => 15,
                'activa' => true,
            ]
        );
    }
}
