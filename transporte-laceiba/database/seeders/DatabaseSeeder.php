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
            ViajeSeeder::class,
            PagoSeeder::class,
            RetiroSeeder::class,
        ]);
    }
}