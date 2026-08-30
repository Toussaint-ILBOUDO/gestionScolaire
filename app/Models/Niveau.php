<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant un niveau scolaire (6ème, 5ème, etc.).
 *
 * Chaque niveau appartient à une école et peut contenir plusieurs classes.
 */
class Niveau extends Model
{
    use HasFactory, SoftDeletes, BelongsToEcole;

    protected $table = 'niveaux';

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'libelle',
        'cycle',
        'ordre_niveau',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordre_niveau' => 'integer',
        ];
    }

    /**
     * Relation : ce niveau a plusieurs classes.
     *
     * @return HasMany<Classe, static>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }
}
