<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NotePolicy extends TenantResourcePolicy
{
    public function view(User $user, Model $record): bool
    {
        return $record instanceof Note && $user->ecole_id === $record->ecole_id;
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof Note && $user->ecole_id === $record->ecole_id;
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Note && $user->ecole_id === $record->ecole_id;
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Note && $user->ecole_id === $record->ecole_id;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof Note && $user->ecole_id === $record->ecole_id;
    }
}
