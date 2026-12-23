<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        return $data;
    }

    protected function afterCreate(): void
    {
        $roleName = $this->form->getRawState()['role'] ?? null;

        if (! $roleName) {
            throw ValidationException::withMessages([
                'role' => 'Peran (role) wajib dipilih.',
            ]);
        }

        $allowedRoles = UserResource::allowedRoleNamesFor(auth()->user());

        if (! in_array($roleName, $allowedRoles, true)) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak berwenang menetapkan peran tersebut.',
            ]);
        }

        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            throw ValidationException::withMessages([
                'role' => 'Peran tidak ditemukan di sistem.',
            ]);
        }

        $this->record->syncRoles([$role->name]);
    }
}
