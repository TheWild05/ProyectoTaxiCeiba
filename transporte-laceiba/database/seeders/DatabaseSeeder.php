<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Solo lo mínimo para que el sistema funcione: el administrador y la tarifa
    public function run(): void
    {
        $this->call([
            UsuarioSeeder::class,
            TarifaSeeder::class,
        ]);
    }
}
