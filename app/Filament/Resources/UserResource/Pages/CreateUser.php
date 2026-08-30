<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Garantit la cohérence rôle / école :
     *  - super-admin : ecole_id forcé à null ;
     *  - admin-ecole : ecole_id obligatoire.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $role = $data['role'] ?? User::ROLE_ADMIN_ECOLE;

        if ($role === User::ROLE_SUPER_ADMIN) {
            $data['ecole_id'] = null;
        }

        abort_unless($data['ecole_id'] !== null, 422, "Le rôle admin-ecole exige une école.");

        return $data;
    }

    protected function afterCreate(): void
    {
        $role = $this->data['role'] ?? User::ROLE_ADMIN_ECOLE;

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

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}