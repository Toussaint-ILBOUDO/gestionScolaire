<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant l'affectation d'un enseignant à une matière-classe.
 *
 * Ce modèle lie un enseignant à une matière spécifique d'une classe
 * pour une année scolaire donnée.
 */
class AffectationEnseignant extends Model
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
        'matiere_classe_id',
        'enseignant_id',
        'date_debut',
        'date_fin',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
        ];
    }

    /**
     * Relation : cette affectation appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette affectation appartient à une matière-classe.
     *
     * @return BelongsTo<MatiereClasse, static>
     */
    public function matiereClasse(): BelongsTo
    {
        return $this->belongsTo(MatiereClasse::class);
    }

    /**
     * Relation : cette affectation appartient à un enseignant.
     *
     * @return BelongsTo<Enseignant, static>
     */
    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }
}
