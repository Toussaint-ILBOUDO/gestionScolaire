<?php

namespace App\Scopes;

use App\Services\EcoleContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Portée globale qui filtre automatiquement les requêtes par ecole_id.
 *
 * Appliquée aux modèles qui utilisent le trait BelongsToEcole.
 * L'identifiant est récupéré depuis le singleton EcoleContext.
 */
class EcoleScope implements Scope
{
    /**
     * Applique le filtre ecole_id à la requête.
     *
     * @param  Builder<Model>  $builder  Le query builder Eloquent
     * @param  Model  $model  Le modèle concerné
     */
    public function apply(Builder $builder, Model $model): void
    {
        $ecoleId = EcoleContext::get();

        if ($ecoleId !== null) {
            $builder->where("{$model->getTable()}.ecole_id", $ecoleId);
        }
    }
}
