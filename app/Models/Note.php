<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une note attribuée à un élève pour une évaluation.
 *
 * La note est liée à une inscription (élève dans une classe) et à une évaluation.
 * Les notes sont en décimal, gérées par la base de données (pas de float en PHP).
 */
class Note extends Model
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
        'evaluation_id',
        'inscription_id',
        'valeur_note',
        'statut_presence',
        'appreciation',
        'saisi_par_user_id',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valeur_note' => 'decimal:3',
        ];
    }

    /**
     * Relation : cette note appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette note appartient à une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : cette note appartient à une évaluation.
     *
     * @return BelongsTo<Evaluation, static>
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /**
     * Relation : cette note appartient à une inscription.
     *
     * @return BelongsTo<Inscription, static>
     */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /**
     * Relation : cette note a été saisie par un utilisateur.
     *
     * @return BelongsTo<User, static>
     */
    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par_user_id');
    }
}
