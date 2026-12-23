<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = [
            'super_admin',
            'manager',
            'admin',
            'ts',
            'marketing',
            'sales_counter',
            'purchasing',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        // Assign super_admin ke user pertama jika belum punya role
        $firstUser = User::query()->orderBy('id')->first();
        if ($firstUser && ! $firstUser->hasAnyRole($roles)) {
            $firstUser->assignRole('super_admin');
        }
    }
}
