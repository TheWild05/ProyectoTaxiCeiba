<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;

class User extends Usuario implements FilamentUser, HasName
{
    // Solo los administradores pueden entrar al panel /admin
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->rol === 'administrador';
    }

    // Nuestra tabla usa "nombre" en lugar de "name"
    public function getFilamentName(): string
    {
        return $this->nombre;
    }
}
