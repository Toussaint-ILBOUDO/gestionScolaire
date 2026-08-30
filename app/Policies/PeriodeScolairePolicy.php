<?php

namespace App\Policies;

use App\Models\PeriodeScolaire;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PeriodeScolairePolicy extends TenantResourcePolicy
{
    public function view(User $user, Model $record): bool
    {
        return $record instanceof PeriodeScolaire && $user->ecole_id === $record->ecole_id;
    }

    public function update(User $user, Model $record): bool
    {
        return $record instanceof PeriodeScolaire && $user->ecole_id === $record->ecole_id;
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof PeriodeScolaire && $user->ecole_id === $record->ecole_id;
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof PeriodeScolaire && $user->ecole_id === $record->ecole_id;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return $record instanceof PeriodeScolaire && $user->ecole_id === $record->ecole_id;
    }
}
