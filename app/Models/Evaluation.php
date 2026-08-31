<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle représentant une évaluation (devoir, composition, etc.).
 *
 * Une évaluation est créée par un utilisateur et rattachée à une matière-classe,
 * une classe et une période scolaire. Elle contient plusieurs notes.
 */
class Evaluation extends Model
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
        'periode_scolaire_id',
        'classe_id',
        'matiere_classe_id',
        'type_evaluation',
        'titre',
        'note_maximale',
        'date_evaluation',
        'statut_evaluation',
        'cree_par_user_id',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_evaluation' => 'date',
            'note_maximale' => 'decimal:3',
        ];
    }

    public const TYPE_DEVOIR_1 = 'DEVOIR_1';

    public const TYPE_DEVOIR_2 = 'DEVOIR_2';

    public const TYPE_COMPOSITION = 'COMPOSITION';

    public const STATUT_BROUILLON = 'BROUILLON';

    public const STATUT_OUVERTE = 'OUVERTE';

    public const STATUT_FERMEE = 'FERMEE';

    /**
     * Liste des types d'évaluation autorisés.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return [self::TYPE_DEVOIR_1, self::TYPE_DEVOIR_2, self::TYPE_COMPOSITION];
    }

    /**
     * Relation : cette évaluation appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette évaluation appartient à une période scolaire.
     *
     * @return BelongsTo<PeriodeScolaire, static>
     */
    public function periodeScolaire(): BelongsTo
    {
        return $this->belongsTo(PeriodeScolaire::class);
    }

    /**
     * Relation : cette évaluation appartient à une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : cette évaluation appartient à une matière-classe.
     *
     * @return BelongsTo<MatiereClasse, static>
     */
    public function matiereClasse(): BelongsTo
    {
        return $this->belongsTo(MatiereClasse::class);
    }

    /**
     * Relation : cette évaluation a été créée par un utilisateur.
     *
     * @return BelongsTo<User, static>
     */
    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par_user_id');
    }

    /**
     * Relation : cette évaluation a plusieurs notes.
     *
     * @return HasMany<Note, static>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
