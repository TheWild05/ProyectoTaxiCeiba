<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class ConductorSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::where('rol', 'conductor')->doesntHave('conductor')->each(function ($usuario) {
            Conductor::factory()->create(['usuario_id' => $usuario->id]);
        });
    }
}