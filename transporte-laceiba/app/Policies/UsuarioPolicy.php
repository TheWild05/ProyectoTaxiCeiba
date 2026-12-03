<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;

class UsuarioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Usuario $usuario): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Usuario $usuario): bool
    {
        return $user->rol === 'administrador';
    }

    public function delete(User $user, Usuario $usuario): bool
    {
        return false;
    }

    public function restore(User $user, Usuario $usuario): bool
    {
        return false;
    }

    public function forceDelete(User $user, Usuario $usuario): bool
    {
        return false;
    }
}
