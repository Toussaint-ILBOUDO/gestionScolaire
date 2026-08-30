<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant une ligne de bulletin pour une matière donnée.
 *
 * Chaque ligne contient les résultats d'un élève pour une matière
 * spécifique dans un bulletin. Les timestamps sont désactivés.
 */
class LigneBulletin extends Model
{
    use BelongsToEcole;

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
        'bulletin_id',
        'matiere_id',
        'section_matiere_id',
        'enseignant_id',
        'coefficient',
        'moyenne',
        'note_min',
        'note_max',
        'rang',
        'appreciation',
        'credit',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'moyenne' => 'decimal:2',
            'note_min' => 'decimal:2',
            'note_max' => 'decimal:2',
            'rang' => 'integer',
            'credit' => 'decimal:2',
        ];
    }

    /**
     * Relation : cette ligne appartient à un bulletin.
     *
     * @return BelongsTo<Bulletin, static>
     */
    public function bulletin(): BelongsTo
    {
        return $this->belongsTo(Bulletin::class);
    }

    /**
     * Relation : cette ligne concerne une matière.
     *
     * @return BelongsTo<Matiere, static>
     */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class);
    }

    /**
     * Relation : cette ligne concerne une section de matière.
     *
     * @return BelongsTo<SectionMatiere, static>
     */
    public function sectionMatiere(): BelongsTo
    {
        return $this->belongsTo(SectionMatiere::class);
    }

    /**
     * Relation : cette ligne concerne un enseignant (nullable).
     *
     * @return BelongsTo<Enseignant, static>
     */
    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class);
    }
}
