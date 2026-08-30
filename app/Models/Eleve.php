<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Modèle représentant un élève.
 *
 * Un élève appartient à une école. Il a des personnes à contacter,
 * des inscriptions, des notes et des absences.
 * Utilise Spatie MediaLibrary pour la gestion des fichiers médias.
 */
class Eleve extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, BelongsToEcole, InteractsWithMedia;

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'nom',
        'prenom',
        'date_naissance',
        'lieu_naissance',
        'sexe',
        'nationalite',
        'adresse_residence',
    ];

    /**
     * Typage des attributs via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
        ];
    }

    /**
     * Relation : cet élève a plusieurs personnes à contacter.
     *
     * @return HasMany<PersonneAContacter, static>
     */
    public function personnesAContacter(): HasMany
    {
        return $this->hasMany(PersonneAContacter::class);
    }

    /**
     * Relation : cet élève a plusieurs inscriptions.
     *
     * @return HasMany<Inscription, static>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Relation : cet élève a plusieurs notes.
     *
     * @return HasMany<Note, static>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * Relation : cet élève a plusieurs absences.
     *
     * @return HasMany<Absence, static>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Relation : inscription courante de cet élève (la plus récente).
     *
     * @return HasOne<Inscription, static>
     */
    public function inscription(): HasOne
    {
        return $this->hasOne(Inscription::class)->latestOfMany();
    }
}
