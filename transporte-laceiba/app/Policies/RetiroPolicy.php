<?php

namespace App\Policies;

use App\Models\Retiro;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RetiroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Retiro $retiro): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Retiro $retiro): bool
    {
        return $user->rol === 'administrador';
    }

    public function delete(User $user, Retiro $retiro): bool
    {
        return false;
    }

    public function restore(User $user, Retiro $retiro): bool
    {
        return false;
    }

    public function forceDelete(User $user, Retiro $retiro): bool
    {
        return false;
    }
}
