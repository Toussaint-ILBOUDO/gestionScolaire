<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle représentant une exécution de calcul des résultats.
 *
 * Ce modèle enregistre chaque lancement du calcul des résultats
 * pour une période, une classe et une année scolaire données.
 * Les timestamps sont désactivés : seul created_at est géré manuellement.
 * Les anciens résultats sont supprimés avant chaque nouveau calcul.
 */
class ExecutionCalcul extends Model
{
    use BelongsToEcole;

    protected $table = 'executions_calculs';

    /**
     * Désactivation des timestamps automatiques.
     * Seul created_at est géré manuellement.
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
        'annee_scolaire_id',
        'periode_scolaire_id',
        'classe_id',
        'execute_par',
        'created_at',
    ];

    /**
     * Relation : cette exécution appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette exécution appartient à une période scolaire.
     *
     * @return BelongsTo<PeriodeScolaire, static>
     */
    public function periodeScolaire(): BelongsTo
    {
        return $this->belongsTo(PeriodeScolaire::class);
    }

    /**
     * Relation : cette exécution concerne une classe.
     *
     * @return BelongsTo<Classe, static>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class);
    }

    /**
     * Relation : cette exécution a été lancée par un utilisateur.
     *
     * @return BelongsTo<User, static>
     */
    public function executePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'execute_par');
    }

    /**
     * Relation : cette exécution a généré plusieurs résultats par matière.
     *
     * @return HasMany<ResultatMatiere, static>
     */
    public function resultatsMatieres(): HasMany
    {
        return $this->hasMany(ResultatMatiere::class);
    }

    /**
     * Relation : cette exécution a généré plusieurs résultats par élève.
     *
     * @return HasMany<ResultatEleve, static>
     */
    public function resultatsEleves(): HasMany
    {
        return $this->hasMany(ResultatEleve::class);
    }
}
