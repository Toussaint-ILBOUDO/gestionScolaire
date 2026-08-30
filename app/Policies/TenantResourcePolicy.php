<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Politique d'accès générique pour les ressources rattachées à une école.
 *
 * Règles :
 *  - super-admin : accès global (lecture/édition/suppression sur toute donnée),
 *    mais ne peut PAS créer une donnée tenant (il n'a pas d'école de rattachement).
 *  - admin-ecole : uniquement sur les enregistrements dont ecole_id correspond
 *    au sien (isolation stricte par tenant).
 *  - tout autre profil : refus.
 */
abstract class TenantResourcePolicy
{
    /**
     * Super-admin : accès global sauf création tenant (qui exige une école).
     * Les autres profils passent par les méthodes ci-dessous.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return $ability === 'create' ? null : true;
        }

        if (! $user->isAdminEcole()) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdminEcole();
    }

    public function view(User $user, Model $record): bool
    {
        return $user->ecole_id === $record->ecole_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminEcole();
    }

    public function update(User $user, Model $record): bool
    {
        return $user->ecole_id === $record->ecole_id;
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->ecole_id === $record->ecole_id;
    }

    public function restore(User $user, Model $record): bool
    {
        return $user->ecole_id === $record->ecole_id;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $user->ecole_id === $record->ecole_id;
    }

    /*
     * Actions groupées / mutations génériques : seuls les admins d'école.
     * La requête sous-jacente reste de toute façon filtrée par ecole_id.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdminEcole();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdminEcole();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isAdminEcole();
    }

    public function reorder(User $user): bool
    {
        return $user->isAdminEcole();
    }
}