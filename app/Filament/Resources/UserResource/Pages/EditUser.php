<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->record) ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Cegah user menonaktifkan akunnya sendiri dari halaman edit
        if ($this->record->id === auth()->id()) {
            $data['is_active'] = true;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $authUser = auth()->user();
        $roleName = $this->form->getRawState()['role'] ?? null;

        // Jika mengedit diri sendiri, pertahankan role yang sudah ada agar tidak self-demote
        if ($this->record->id !== $authUser?->id && $roleName) {
            $allowedRoles = UserResource::allowedRoleNamesFor($authUser);

            if (! in_array($roleName, $allowedRoles, true)) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak berwenang mengubah peran ke level tersebut.',
                ]);
            }

            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role) {
                $this->record->syncRoles([$role->name]);
            }
        }

        // Cabut semua token Sanctum jika akun nonaktif
        if (! $this->record->is_active) {
            $this->record->tokens()->delete();

            Notification::make()
                ->title('Token API dicabut')
                ->body('Akun nonaktif; seluruh sesi token Sanctum pengguna telah dihapus.')
                ->warning()
                ->send();
        }
    }
}
