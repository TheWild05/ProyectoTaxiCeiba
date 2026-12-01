<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::factory()->administrador()->create([
            'nombre' => 'Administrador',
            'email' => 'wildom0519@gmail.com',
            'telefono' => '94613578',
        ]);

        Usuario::factory()->count(5)->conductor()->create();
        Usuario::factory()->count(20)->create();
    }
}
