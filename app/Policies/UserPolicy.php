<?php

namespace App\Policies;

use App\Models\User;

/**
 * La gestion des comptes utilisateurs est réservée au super-admin.
 * Un admin-ecole ne peut ni consulter, ni modifier les comptes
 * (y compris le sien via le panneau).
 */
class UserPolicy
{
    public function before(User $user, string $ability): bool
    {
        return $user->isSuperAdmin();
    }

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, User $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user, User $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, User $record): bool
    {
        return $user->isSuperAdmin();
    }
}