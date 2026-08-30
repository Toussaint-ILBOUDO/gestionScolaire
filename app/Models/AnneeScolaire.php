<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une année scolaire.
 *
 * Une année scolaire appartient à une école et contient
 * des périodes, des classes, des bulletins, etc.
 */
class AnneeScolaire extends Model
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
        'date_debut',
        'date_fin',
        'est_active',
        'est_verrouillee',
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
            'est_active' => 'boolean',
            'est_verrouillee' => 'boolean',
        ];
    }

    /**
     * Relation : cette année scolaire a plusieurs périodes.
     *
     * @return HasMany<PeriodeScolaire, static>
     */
    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeScolaire::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs classes.
     *
     * @return HasMany<Classe, static>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs matières-classe.
     *
     * @return HasMany<MatiereClasse, static>
     */
    public function matieresClasses(): HasMany
    {
        return $this->hasMany(MatiereClasse::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs inscriptions.
     *
     * @return HasMany<Inscription, static>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs affectations enseignant.
     *
     * @return HasMany<AffectationEnseignant, static>
     */
    public function affectationsEnseignants(): HasMany
    {
        return $this->hasMany(AffectationEnseignant::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs configurations.
     *
     * @return HasMany<Configuration, static>
     */
    public function configurations(): HasMany
    {
        return $this->hasMany(Configuration::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs exécutions de calcul.
     *
     * @return HasMany<ExecutionCalcul, static>
     */
    public function executionsCalculs(): HasMany
    {
        return $this->hasMany(ExecutionCalcul::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs bulletins.
     *
     * @return HasMany<Bulletin, static>
     */
    public function bulletins(): HasMany
    {
        return $this->hasMany(Bulletin::class);
    }

    /**
     * Relation : cette année scolaire a plusieurs cartes scolaires.
     *
     * @return HasMany<CarteScolaire, static>
     */
    public function cartesScolaires(): HasMany
    {
        return $this->hasMany(CarteScolaire::class);
    }
}
