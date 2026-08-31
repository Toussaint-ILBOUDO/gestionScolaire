<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant une absence d'un élève.
 *
 * L'absence est liée à une inscription (élève dans une classe),
 * à une période scolaire et à une année scolaire.
 */
class Absence extends Model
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
        'date_absence',
        'est_justifiee',
        'motif',
        'nombre_heures',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_absence' => 'date',
            'est_justifiee' => 'boolean',
            'nombre_heures' => 'decimal:2',
        ];
    }

    /**
     * Relation : cette absence appartient à une année scolaire.
     *
     * @return BelongsTo<AnneeScolaire, static>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class);
    }

    /**
     * Relation : cette absence appartient à une période scolaire.
     *
     * @return BelongsTo<PeriodeScolaire, static>
     */
    public function periodeScolaire(): BelongsTo
    {
        return $this->belongsTo(PeriodeScolaire::class);
    }

    /**
     * Relation : cette absence appartient à une inscription.
     *
     * @return BelongsTo<Inscription, static>
     */
    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }
}
