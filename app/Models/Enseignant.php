<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant un enseignant.
 *
 * Un enseignant appartient à une école et peut être affecté
 * à plusieurs matières-classe via AffectationEnseignant.
 */
class Enseignant extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'nom',
        'prenom',
        'email',
        'telephone',
        'specialite',
        'date_embauche',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_embauche' => 'date',
        ];
    }

    /**
     * Relation : cet enseignant a plusieurs affectations.
     *
     * @return HasMany<AffectationEnseignant, static>
     */
    public function affectations(): HasMany
    {
        return $this->hasMany(AffectationEnseignant::class);
    }
}
