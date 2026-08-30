<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une matière enseignée.
 *
 * Une matière appartient à une école et à une section de matière.
 * Elle peut avoir une matière parente (auto-référentiel pour les sous-matières).
 * Elle est liée aux classes via MatiereClasse.
 */
class Matiere extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'section_matiere_id',
        'matiere_parent_id',
        'code_matiere',
        'libelle_court',
        'libelle_long',
        'type_matiere',
        'coefficient_intrinseque',
        'ordre_affichage',
    ];

    /**
     * Contraintes métier alignées sur les CHECK de la table `matieres`,
     * appliquées à toute sauvegarde, quel que soit le point d'entrée :
     *
     * - COMPOSITE        : pas de matière parente, pas de coefficient.
     * - SIMPLE sans parent : coefficient NULL (géré au niveau des classes).
     * - SIMPLE avec parent : coefficient obligatoirement > 0 (validation formulaire).
     */
    protected static function booted(): void
    {
        static::saving(function (Matiere $matiere): void {
            if ($matiere->type_matiere === 'COMPOSITE') {
                $matiere->matiere_parent_id = null;
                $matiere->coefficient_intrinseque = null;

                return;
            }

            if ($matiere->type_matiere === 'SIMPLE' && blank($matiere->matiere_parent_id)) {
                $matiere->coefficient_intrinseque = null;
            }
        });
    }

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'coefficient_intrinseque' => 'decimal:3',
        ];
    }

    /**
     * Relation : cette matière appartient à une section de matière.
     *
     * @return BelongsTo<SectionMatiere, static>
     */
    public function sectionMatiere(): BelongsTo
    {
        return $this->belongsTo(SectionMatiere::class);
    }

    /**
     * Relation : cette matière a une matière parente (sous-matière).
     *
     * @return BelongsTo<Matiere, static>
     */
    public function matiereParent(): BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_parent_id');
    }

    /**
     * Relation : cette matière a plusieurs sous-matières.
     *
     * @return HasMany<Matiere, static>
     */
    public function sousMatieres(): HasMany
    {
        return $this->hasMany(Matiere::class, 'matiere_parent_id');
    }

    /**
     * Relation : cette matière est affectée à plusieurs classes.
     *
     * @return HasMany<MatiereClasse, static>
     */
    public function matieresClasses(): HasMany
    {
        return $this->hasMany(MatiereClasse::class);
    }
}
