<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle représentant le bulletin scolaire d'un élève.
 *
 * Le bulletin est généré lors d'une exécution de calcul pour une période
 * et une classe données. Il contient des lignes de bulletin par matière.
 */
class Bulletin extends Model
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
        'inscription_id',
        'classe_id',
        'execution_calcul_id',
        'certifie_par',
        'moyenne_generale',
        'rang_general',
        'appreciation',
        'decision',
        'date_generation',
        'date_certification',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moyenne_generale' => 'decimal:2',
            'rang_general' => 'integer',
            'date_generation' => 'datetime',
            'date_certification' => 'datetime',
        ];
    }

    /**
     * Relation : ce bulletin appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : ce bulletin appartient à une période scolaire.
     *
     * @return BelongsTo<PeriodeScolaire, static>
     */
    public function periodeScolaire(): BelongsTo
    {
        return $this->belongsTo(PeriodeScolaire::class);
    }

    /**
     * Relation : ce bulletin concerne une inscription.
     *
     * @return BelongsTo<Inscription, static>
     */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    /**
     * Relation : ce bulletin concerne une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : ce bulletin a été généré par une exécution de calcul.
     *
     * @return BelongsTo<ExecutionCalcul, static>
     */
    public function executionCalcul(): BelongsTo
    {
        return $this->belongsTo(ExecutionCalcul::class);
    }

    /**
     * Relation : ce bulletin a été certifié par un utilisateur (nullable).
     *
     * @return BelongsTo<User, static>
     */
    public function certifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certifie_par');
    }

    /**
     * Relation : ce bulletin a plusieurs lignes de bulletin.
     *
     * @return HasMany<LigneBulletin, static>
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneBulletin::class);
    }
}
