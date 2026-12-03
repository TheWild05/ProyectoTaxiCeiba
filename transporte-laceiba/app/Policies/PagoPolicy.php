<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PagoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->rol === 'administrador';
    }

    public function view(User $user, Pago $pago): bool
    {
        return $user->rol === 'administrador';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Pago $pago): bool
    {
        return false;
    }

    public function delete(User $user, Pago $pago): bool
    {
        return false;
    }

    public function restore(User $user, Pago $pago): bool
    {
        return false;
    }

    public function forceDelete(User $user, Pago $pago): bool
    {
        return false;
    }
}
