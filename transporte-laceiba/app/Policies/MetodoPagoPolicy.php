<?php

namespace App\Policies;

use App\Models\MetodoPago;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MetodoPagoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, MetodoPago $metodoPago): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MetodoPago $metodoPago): bool
    {
        return false;
    }

    public function delete(User $user, MetodoPago $metodoPago): bool
    {
        return false;
    }

    public function restore(User $user, MetodoPago $metodoPago): bool
    {
        return false;
    }

    public function forceDelete(User $user, MetodoPago $metodoPago): bool
    {
        return false;
    }
}
