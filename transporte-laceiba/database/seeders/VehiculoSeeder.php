<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Vehiculo;
use Illuminate\Database\Seeder;

class VehiculoSeeder extends Seeder
{
    public function run(): void
    {
        Conductor::all()->each(function ($conductor) {
            Vehiculo::factory()->create(['conductor_id' => $conductor->id]);
        });
    }
}