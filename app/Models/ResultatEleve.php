<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant le résultat global d'un élève pour une période.
 *
 * Ce résultat agrège les moyennes de toutes les matières d'un élève
 * pour une période scolaire donnée. Calculé lors d'une exécution.
 * Les timestamps sont désactivés.
 */
class ResultatEleve extends Model
{
    use BelongsToEcole;

    protected $table = 'resultats_eleves';

    /**
     * Désactivation des timestamps automatiques.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'execution_calcul_id',
        'periode_scolaire_id',
        'inscription_id',
        'moyenne_generale',
        'moyenne_minimax',
        'moyenne_maximax',
        'rang_general',
        'total_points',
        'credit',
        'appreciation',
        'decision',
        'created_at',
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
            'moyenne_minimax' => 'decimal:2',
            'moyenne_maximax' => 'decimal:2',
            'rang_general' => 'integer',
            'total_points' => 'decimal:2',
            'credit' => 'decimal:2',
        ];
    }

    /**
     * Relation : ce résultat a été généré par une exécution de calcul.
     *
     * @return BelongsTo<ExecutionCalcul, static>
     */
    public function executionCalcul(): BelongsTo
    {
        return $this->belongsTo(ExecutionCalcul::class);
    }

    /**
     * Relation : ce résultat concerne une période scolaire.
     *
     * @return BelongsTo<PeriodeScolaire, static>
     */
    public function periodeScolaire(): BelongsTo
    {
        return $this->belongsTo(PeriodeScolaire::class);
    }

    /**
     * Relation : ce résultat concerne une inscription.
     *
     * @return BelongsTo<Inscription, static>
     */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }
}
