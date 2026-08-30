<?php

namespace App\Filament\Resources\Traits;

use App\Services\EcoleContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtre automatiquement les requêtes Filament par ecole_id
 * en utilisant le contexte école courant.
 *
 * À utiliser sur les classes Resource Filament.
 */
trait ScopedByEcole
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $ecoleId = EcoleContext::get();

        if ($ecoleId !== null) {
            $query->where('ecole_id', $ecoleId);
        }

        return $query;
    }
}
