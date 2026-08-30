<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle représentant l'affectation d'une matière à une classe pour une année.
 *
 * Ce modèle fait le lien entre une matière et une classe au sein d'une année scolaire.
 * Il est utilisé pour gérer les évaluations, affectations enseignants et résultats.
 */
class MatiereClasse extends Model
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
        'classe_id',
        'matiere_id',
        'coefficient',
        'volume_horaire',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'volume_horaire' => 'decimal:2',
        ];
    }

    /**
     * Relation : cette matière-classe appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette matière-classe appartient à une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : cette matière-classe appartient à une matière.
     *
     * @return BelongsTo<Matiere, static>
     */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /**
     * Relation : cette matière-classe a plusieurs évaluations.
     *
     * @return HasMany<Evaluation, static>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    /**
     * Relation : cette matière-classe a plusieurs affectations enseignant.
     *
     * @return HasMany<AffectationEnseignant, static>
     */
    public function affectationsEnseignants(): HasMany
    {
        return $this->hasMany(AffectationEnseignant::class);
    }

    /**
     * Relation : cette matière-classe a plusieurs résultats par matière.
     *
     * @return HasMany<ResultatMatiere, static>
     */
    public function resultatsMatieres(): HasMany
    {
        return $this->hasMany(ResultatMatiere::class);
    }

    /**
     * Relation : affectation enseignant la plus récente pour cette matière-classe.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne<AffectationEnseignant, static>
     */
    public function affectationEnseignant(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(AffectationEnseignant::class)->latestOfMany();
    }
}
