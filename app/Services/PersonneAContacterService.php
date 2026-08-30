<?php

namespace App\Services;

use App\Models\PersonneAContacter;
use Illuminate\Support\Facades\DB;

class PersonneAContacterService
{
    /**
     * Créer une personne à contacter liée à un élève.
     */
    public function creer(array $data, int $eleveId, int $ecoleId): PersonneAContacter
    {
        return DB::transaction(function () use ($data, $eleveId, $ecoleId) {
            $ordre = PersonneAContacter::where('eleve_id', $eleveId)->max('ordre_priorite') ?? 0;

            return PersonneAContacter::create(array_merge($data, [
                'ecole_id' => $ecoleId,
                'eleve_id' => $eleveId,
                'ordre_priorite' => $ordre + 1,
            ]));
        });
    }

    /**
     * Mettre à jour une personne à contacter.
     */
    public function mettreAJour(PersonneAContacter $personne, array $data): PersonneAContacter
    {
        $personne->update($data);
        return $personne->fresh();
    }

    /**
     * Supprimer une personne à contacter.
     */
    public function supprimer(PersonneAContacter $personne): void
    {
        $personne->delete();
    }
}
