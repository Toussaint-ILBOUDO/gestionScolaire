<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle représentant une personne à contacter pour un élève.
 *
 * Ce modèle stocke les informations de contact (parent, tuteur, etc.)
 * liées à un élève donné.
 */
class PersonneAContacter extends Model
{
    use HasFactory, BelongsToEcole;

    protected $table = 'personnes_a_contacter';

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'eleve_id',
        'nom',
        'prenom',
        'relation',
        'telephone_principal',
        'telephone_secondaire',
        'email',
        'profession',
        'adresse',
        'est_representant_legal',
        'est_contact_urgence',
        'ordre_priorite',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'est_representant_legal' => 'boolean',
            'est_contact_urgence' => 'boolean',
        ];
    }

    /**
     * Relation : cette personne appartient à un élève.
     *
     * @return BelongsTo<Eleve, static>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class);
    }
}
