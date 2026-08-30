<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\PermissionRegistrar;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataForSave(array $data): array
    {
        $role = $data['role'] ?? $this->record->roleName();

        if ($role === User::ROLE_SUPER_ADMIN) {
            $data['ecole_id'] = null;
        }

        abort_unless($data['ecole_id'] !== null, 422, "Le rôle admin-ecole exige une école.");

        return $data;
    }

    protected function afterSave(): void
    {
        $role = $this->data['role'] ?? $this->record->roleName();

        if ($role === null) {
            return;
        }

        $this->assignerRole($this->record, $role);
    }

    protected function assignerRole(User $user, string $role): void
    {
        $registrar = app(PermissionRegistrar::class);

        $registrar->setPermissionsTeamId($user->ecole_id);
        $user->syncRoles($role);

        // Restaurer le contexte team de l'utilisateur courant (super-admin : null).
        $registrar->setPermissionsTeamId(auth()->user()?->ecole_id);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}