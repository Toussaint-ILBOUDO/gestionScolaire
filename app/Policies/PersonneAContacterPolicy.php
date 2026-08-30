<?php

namespace App\Policies;

use App\Models\PersonneAContacter;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PersonneAContacterPolicy extends TenantResourcePolicy
{
    public function view(User $user, Model $record): bool
    {
        return $record instanceof PersonneAContacter && $user->ecole_id === $record->ecole_id;
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof PersonneAContacter && $user->ecole_id === $record->ecole_id;
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof PersonneAContacter && $user->ecole_id === $record->ecole_id;
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof PersonneAContacter && $user->ecole_id === $record->ecole_id;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof PersonneAContacter && $user->ecole_id === $record->ecole_id;
    }
}
