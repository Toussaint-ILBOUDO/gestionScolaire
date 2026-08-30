<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une période scolaire (trimestre, semestre, etc.).
 *
 * Chaque période appartient à une école et à une année scolaire.
 * Elle est liée aux évaluations, absences, résultats et bulletins.
 */
class PeriodeScolaire extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    protected $table = 'periodes_scolaires';

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'annee_scolaire_id',
        'libelle',
        'numero_ordre',
        'date_debut',
        'date_fin',
        'est_cloturee',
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
            'numero_ordre' => 'integer',
            'est_cloturee' => 'boolean',
        ];
    }

    /**
     * Relation : cette période appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette période a plusieurs évaluations.
     *
     * @return HasMany<Evaluation, static>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    /**
     * Relation : cette période a plusieurs absences.
     *
     * @return HasMany<Absence, static>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Relation : cette période a plusieurs exécutions de calcul.
     *
     * @return HasMany<ExecutionCalcul, static>
     */
    public function executionsCalculs(): HasMany
    {
        return $this->hasMany(ExecutionCalcul::class);
    }

    /**
     * Relation : cette période a plusieurs résultats par matière.
     *
     * @return HasMany<ResultatMatiere, static>
     */
    public function resultatsMatieres(): HasMany
    {
        return $this->hasMany(ResultatMatiere::class);
    }

    /**
     * Relation : cette période a plusieurs résultats par élève.
     *
     * @return HasMany<ResultatEleve, static>
     */
    public function resultatsEleves(): HasMany
    {
        return $this->hasMany(ResultatEleve::class);
    }

    /**
     * Relation : cette période a plusieurs bulletins.
     *
     * @return HasMany<Bulletin, static>
     */
    public function bulletins(): HasMany
    {
        return $this->hasMany(Bulletin::class);
    }
}
