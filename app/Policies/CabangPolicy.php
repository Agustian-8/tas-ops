<?php

namespace App\Policies;

use App\Models\Cabang;
use App\Models\User;

class CabangPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function view(User $user, Cabang $cabang): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager']);
    }

    public function update(User $user, Cabang $cabang): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager']);
    }

    public function delete(User $user, Cabang $cabang): bool
    {
        return $user->is_active && $user->hasRole('super_admin');
    }
}
