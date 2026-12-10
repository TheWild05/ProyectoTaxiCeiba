<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            ConductorSeeder::class,
            VehiculoSeeder::class,
            MetodoPagoSeeder::class,
            TarifaSeeder::class,
            ViajeSeeder::class,
            PagoSeeder::class,
            RetiroSeeder::class,
            CalificacionSeeder::class,
            ReclamoSeeder::class,
            ViajeEnCursoSeeder::class,
        ]);
    }
}