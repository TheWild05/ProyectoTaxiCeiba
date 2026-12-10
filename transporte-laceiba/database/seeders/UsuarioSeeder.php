<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    // Solo el administrador. Los demás usuarios se registran desde la aplicación
    public function run(): void
    {
        Usuario::factory()->administrador()->create([
            'nombre' => 'Administrador',
            'email' => 'wildom0519@gmail.com',
            'telefono' => '94613578',
        ]);
    }
}
