<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une classe scolaire.
 *
 * Une classe appartient à une école, une année scolaire et un niveau.
 * Elle contient des inscriptions, évaluations, notes et absences.
 */
class Classe extends Model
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
        'niveau_id',
        'nom_classe',
        'capacite_max',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacite_max' => 'integer',
        ];
    }

    /**
     * Relation : cette classe appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette classe appartient à un niveau.
     *
     * @return BelongsTo<Niveau, static>
     */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class);
    }

    /**
     * Relation : cette classe a plusieurs matières-classe.
     *
     * @return HasMany<MatiereClasse, static>
     */
    public function matieresClasses(): HasMany
    {
        return $this->hasMany(MatiereClasse::class);
    }

    /**
     * Relation : cette classe a plusieurs inscriptions.
     *
     * @return HasMany<Inscription, static>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Relation : cette classe a plusieurs évaluations.
     *
     * @return HasMany<Evaluation, static>
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    /**
     * Relation : cette classe a plusieurs notes.
     *
     * @return HasMany<Note, static>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * Relation : cette classe a plusieurs absences.
     *
     * @return HasMany<Absence, static>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Relation : cette classe a plusieurs bulletins.
     *
     * @return HasMany<Bulletin, static>
     */
    public function bulletins(): HasMany
    {
        return $this->hasMany(Bulletin::class);
    }
}
