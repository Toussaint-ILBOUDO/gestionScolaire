<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant un fichier uploadé dans le système.
 *
 * Un fichier est créé par un utilisateur et appartient à une école.
 * Il peut s'agir de documents, images, ou tout type de fichier.
 */
class Fichier extends Model
{
    use HasFactory, BelongsToEcole;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'cree_par',
        'nom',
        'chemin',
        'type_mime',
        'taille',
        'description',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taille' => 'integer',
        ];
    }

    /**
     * Relation : ce fichier a été créé par un utilisateur.
     *
     * @return BelongsTo<User, static>
     */
    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }
}
