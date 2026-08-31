<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant une configuration système pour une école.
 *
 * La configuration peut être globale à l'école ou liée à une année scolaire.
 * Elle stocke des paramètres clé-valeur pour le fonctionnement du système.
 */
class Configuration extends Model
{
    use HasFactory, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'annee_scolaire_id',
        'cle',
        'valeur',
        'type_valeur',
    ];

    public const CLE_COEF_DEVOIR = 'coef_devoir';

    public const CLE_COEF_COMPOSITION = 'coef_composition';

    public const CLE_VALEUR_POINT_ABSENCE = 'valeur_point_absence';

    /**
     * Relation : cette configuration appartient à une année scolaire (nullable).
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }
}
