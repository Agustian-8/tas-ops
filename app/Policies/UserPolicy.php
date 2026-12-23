<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $penggunaAktif): bool
    {
        return $penggunaAktif->is_active
            && $penggunaAktif->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function view(User $penggunaAktif, User $targetPengguna): bool
    {
        if ($penggunaAktif->hasRole('super_admin')) {
            return true;
        }

        if ($penggunaAktif->hasRole('manager')) {
            return ! $targetPengguna->hasRole('super_admin');
        }

        if ($penggunaAktif->hasRole('admin')) {
            return ! $targetPengguna->adalahStafUtama();
        }

        return false;
    }

    public function create(User $penggunaAktif): bool
    {
        return $penggunaAktif->is_active
            && $penggunaAktif->hasAnyRole(['super_admin', 'manager', 'admin']);
    }

    public function update(User $penggunaAktif, User $targetPengguna): bool
    {
        if (! $penggunaAktif->is_active) {
            return false;
        }

        if ($penggunaAktif->hasRole('super_admin')) {
            return true;
        }

        if ($penggunaAktif->hasRole('manager')) {
            return ! $targetPengguna->hasRole('super_admin');
        }

        if ($penggunaAktif->hasRole('admin')) {
            return ! $targetPengguna->adalahStafUtama();
        }

        return false;
    }

    public function delete(User $penggunaAktif, User $targetPengguna): bool
    {
        return $penggunaAktif->hasRole('super_admin')
            && $penggunaAktif->id !== $targetPengguna->id;
    }
}
