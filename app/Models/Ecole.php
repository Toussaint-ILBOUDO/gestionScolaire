<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modèle représentant une école dans le système SaaS.
 *
 * Chaque école correspond à un tenant (locataire). Toutes les données
 * du système sont isolées par ecole_id grâce au scope global EcoleScope.
 *
 * @property int $id
 * @property string $nom
 * @property string|null $adresse
 * @property string|null $telephone
 * @property string|null $email
 * @property bool $statut
 */
class Ecole extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code_ecole',
        'nom_officiel',
        'sigle',
        'devise',
        'adresse_physique',
        'telephone_principal',
        'email_contact',
        'logo_fichier_id',
        'entete_bulletin_fichier_id',
        'statut',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => 'boolean',
        ];
    }

    /**
     * Relation : cette école a plusieurs années scolaires.
     *
     * @return HasMany<AnneeScolaire, static>
     */
    public function anneesScolaires(): HasMany
    {
        return $this->hasMany(AnneeScolaire::class);
    }

    /**
     * Relation : cette école a plusieurs niveaux.
     *
     * @return HasMany<Niveau, static>
     */
    public function niveaux(): HasMany
    {
        return $this->hasMany(Niveau::class);
    }

    /**
     * Relation : cette école a plusieurs classes.
     *
     * @return HasMany<Classe, static>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class);
    }

    /**
     * Relation : cette école a plusieurs sections de matière.
     *
     * @return HasMany<SectionMatiere, static>
     */
    public function sectionsMatieres(): HasMany
    {
        return $this->hasMany(SectionMatiere::class);
    }

    /**
     * Relation : cette école a plusieurs matières.
     *
     * @return HasMany<Matiere, static>
     */
    public function matieres(): HasMany
    {
        return $this->hasMany(Matiere::class);
    }

    /**
     * Relation : cette école a plusieurs enseignants.
     *
     * @return HasMany<Enseignant, static>
     */
    public function enseignants(): HasMany
    {
        return $this->hasMany(Enseignant::class);
    }

    /**
     * Relation : cette école a plusieurs élèves.
     *
     * @return HasMany<Eleve, static>
     */
    public function eleves(): HasMany
    {
        return $this->hasMany(Eleve::class);
    }

    /**
     * Relation : cette école a plusieurs utilisateurs.
     *
     * @return HasMany<User, static>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Relation : cette école a plusieurs fichiers.
     *
     * @return HasMany<Fichier, static>
     */
    public function fichiers(): HasMany
    {
        return $this->hasMany(Fichier::class);
    }
}
