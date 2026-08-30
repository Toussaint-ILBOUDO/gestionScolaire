<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant l'inscription d'un élève dans une classe.
 *
 * Une inscription lie un élève à une classe pour une année scolaire.
 * Elle est la clé de voûte pour les notes, absences, résultats et bulletins.
 */
class Inscription extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'annee_scolaire_id',
        'classe_id',
        'eleve_id',
        'date_inscription',
        'statut_inscription',
        'numero_matricule_local',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_inscription' => 'date',
        ];
    }

    /**
     * Relation : cette inscription appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette inscription appartient à une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : cette inscription concerne un élève.
     *
     * @return BelongsTo<Eleve, static>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }

    /**
     * Relation : cette inscription a plusieurs notes.
     *
     * @return HasMany<Note, static>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * Relation : cette inscription a plusieurs absences.
     *
     * @return HasMany<Absence, static>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Relation : cette inscription a plusieurs résultats par matière.
     *
     * @return HasMany<ResultatMatiere, static>
     */
    public function resultatsMatieres(): HasMany
    {
        return $this->hasMany(ResultatMatiere::class);
    }

    /**
     * Relation : cette inscription a plusieurs résultats par élève.
     *
     * @return HasMany<ResultatEleve, static>
     */
    public function resultatsEleves(): HasMany
    {
        return $this->hasMany(ResultatEleve::class);
    }

    /**
     * Relation : cette inscription a plusieurs bulletins.
     *
     * @return HasMany<Bulletin, static>
     */
    public function bulletins(): HasMany
    {
        return $this->hasMany(Bulletin::class);
    }

    /**
     * Relation : cette inscription a plusieurs cartes scolaires.
     *
     * @return HasMany<CarteScolaire, static>
     */
    public function cartesScolaires(): HasMany
    {
        return $this->hasMany(CarteScolaire::class);
    }
}
