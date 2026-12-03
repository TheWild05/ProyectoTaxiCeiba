<?php

namespace App\Policies;

use App\Models\Conductor;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ConductorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Conductor $conductor): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Conductor $conductor): bool
    {
        return $user->rol === 'administrador';
    }

    public function delete(User $user, Conductor $conductor): bool
    {
        return false;
    }

    public function restore(User $user, Conductor $conductor): bool
    {
        return false;
    }

    public function forceDelete(User $user, Conductor $conductor): bool
    {
        return false;
    }
}
