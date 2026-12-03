<?php

namespace App\Policies;

use App\Models\Tarifa;
use App\Models\User;

class TarifaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Tarifa $tarifa): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function update(User $user, Tarifa $tarifa): bool
    {
        return $user->rol === 'administrador';
    }

    // La tarifa activa no se puede borrar
    public function delete(User $user, Tarifa $tarifa): bool
    {
        return $user->rol === 'administrador' && !$tarifa->activa;
    }
}
