<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Auth\Access\Response;

class VehiculoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Vehiculo $vehiculo): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Vehiculo $vehiculo): bool
    {
        return false;
    }

    public function delete(User $user, Vehiculo $vehiculo): bool
    {
        return false;
    }

    public function restore(User $user, Vehiculo $vehiculo): bool
    {
        return false;
    }

    public function forceDelete(User $user, Vehiculo $vehiculo): bool
    {
        return false;
    }
}
