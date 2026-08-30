<?php

namespace App\Policies;

use App\Models\MatiereClasse;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MatiereClassePolicy extends TenantResourcePolicy
{
    public function view(User $user, Model $record): bool
    {
        return $record instanceof MatiereClasse && $user->ecole_id === $record->ecole_id;
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof MatiereClasse && $user->ecole_id === $record->ecole_id;
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof MatiereClasse && $user->ecole_id === $record->ecole_id;
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof MatiereClasse && $user->ecole_id === $record->ecole_id;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof MatiereClasse && $user->ecole_id === $record->ecole_id;
    }
}
