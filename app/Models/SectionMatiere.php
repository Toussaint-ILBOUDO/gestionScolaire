<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une section de matière (Mathématiques, Français, etc.).
 *
 * Chaque section appartient à une école et regroupe plusieurs matières.
 */
class SectionMatiere extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'libelle',
        'ordre_affichage',
    ];

    /**
     * Relation : cette section a plusieurs matières.
     *
     * @return HasMany<Matiere, static>
     */
    public function matieres(): HasMany
    {
        return $this->hasMany(Matiere::class);
    }
}
