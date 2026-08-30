<?php

namespace App\Policies;

use App\Models\User;

/**
 * Le référentiel des écoles est administrable uniquement par le super-admin.
 */
class EcolePolicy
{
    public function before(User $user, string $ability): bool
    {
        return $user->isSuperAdmin();
    }

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user, $record): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, $record): bool
    {
        return $user->isSuperAdmin();
    }
}