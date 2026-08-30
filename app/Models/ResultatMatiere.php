<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant le résultat d'une matière pour une inscription donnée.
 *
 * Ce résultat est calculé lors d'une exécution de calcul et stocké
 * de manière immutable. Les timestamps sont désactivés.
 */
class ResultatMatiere extends Model
{
    use BelongsToEcole;

    protected $table = 'resultats_matieres';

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
        'matiere_classe_id',
        'moyenne',
        'rang',
        'appreciation',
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
            'moyenne' => 'decimal:2',
            'rang' => 'integer',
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

    /**
     * Relation : ce résultat concerne une matière-classe.
     *
     * @return BelongsTo<MatiereClasse, static>
     */
    public function matiereClasse(): BelongsTo
    {
        return $this->belongsTo(MatiereClasse::class);
    }
}
