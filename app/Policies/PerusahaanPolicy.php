<?php

namespace App\Policies;

use App\Models\Perusahaan;
use App\Models\User;

class PerusahaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function view(User $user, Perusahaan $perusahaan): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager']);
    }

    public function update(User $user, Perusahaan $perusahaan): bool
    {
        return $user->is_active && $user->hasAnyRole(['super_admin', 'manager']);
    }

    public function delete(User $user, Perusahaan $perusahaan): bool
    {
        return $user->is_active && $user->hasRole('super_admin');
    }
}
