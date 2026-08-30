<?php

namespace App\Traits;

use App\Models\Ecole;
use App\Scopes\EcoleScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait à appliquer sur les modèles qui appartiennent à une école.
 *
 * Enregistre automatiquement :
 * - La portée globale EcoleScope pour filtrer par ecole_id
 * - La relation belongsTo vers le modèle Ecole
 * - L'attribut ecole_id dans la liste fillable
 */
trait BelongsToEcole
{
    /**
     * Boot du trait : applique la portée globale EcoleScope.
     *
     * Cette méthode est appelée automatiquement par Eloquent au chargement du trait.
     */
    public static function bootBelongsToEcole(): void
    {
        static::addGlobalScope(new EcoleScope);
    }

    /**
     * Relation : ce modèle appartient à une école.
     *
     * @return BelongsTo<Ecole, static>
     */
    public function ecole(): BelongsTo
    {
        return $this->belongsTo(Ecole::class);
    }

    /**
     * Ajoute ecole_id à la liste des attributs modifiables.
     */
    public function initializeBelongsToEcole(): void
    {
        $this->fillable[] = 'ecole_id';
    }
}
