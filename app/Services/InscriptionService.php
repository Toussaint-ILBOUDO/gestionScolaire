<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use Illuminate\Support\Facades\DB;

class InscriptionService
{
    /**
     * Inscrire un élève dans une classe pour une année scolaire.
     * Génère automatiquement le matricule local.
     *
     * Validation cross-tenant : l'élève, la classe et l'année scolaire
     * doivent impérativement appartenir à la même école.
     *
     * @throws \InvalidArgumentException si l'isolation par école est violée
     */
    public function inscrire(Eleve $eleve, int $classeId, int $anneeId, int $ecoleId, ?string $dateInscription = null): Inscription
    {
        if ($eleve->ecole_id !== $ecoleId) {
            throw new \InvalidArgumentException("Cet élève n'appartient pas à l'école demandée.");
        }

        $classe = Classe::query()->where('ecole_id', $ecoleId)->find($classeId);
        if ($classe === null) {
            throw new \InvalidArgumentException("Cette classe n'appartient pas à l'école demandée.");
        }

        $annee = AnneeScolaire::query()->where('ecole_id', $ecoleId)->find($anneeId);
        if ($annee === null) {
            throw new \InvalidArgumentException("Cette année scolaire n'appartient pas à l'école demandée.");
        }

        // Droite d'unicité étendue à l'école : deux écoles peuvent chacune
        // inscrire les mêmes numéros, mais jamais au sein de la même.
        return DB::transaction(function () use ($eleve, $classeId, $anneeId, $ecoleId, $dateInscription) {
            if ($this->verifierUnicite($eleve->id, $anneeId, $ecoleId)) {
                throw new \InvalidArgumentException('Cet élève est déjà inscrit pour cette année scolaire.');
            }

            $eleveService = app(EleveService::class);
            $matricule = $eleveService->genererMatricule($ecoleId, $anneeId);

            return Inscription::create([
                'ecole_id' => $ecoleId,
                'annee_scolaire_id' => $anneeId,
                'classe_id' => $classeId,
                'eleve_id' => $eleve->id,
                'date_inscription' => filled($dateInscription)
                    ? \Carbon\Carbon::parse($dateInscription)->toDateString()
                    : now()->toDateString(),
                'statut_inscription' => 'ACTIF',
                'numero_matricule_local' => $matricule,
            ]);
        });
    }

    /**
     * Vérifier qu'un élève n'est pas déjà inscrit pour l'année donnée
     * au sein de son école.
     */
    public function verifierUnicite(int $eleveId, int $anneeId, ?int $ecoleId = null): bool
    {
        return Inscription::query()
            ->when($ecoleId !== null, fn ($q) => $q->where('ecole_id', $ecoleId))
            ->where('eleve_id', $eleveId)
            ->where('annee_scolaire_id', $anneeId)
            ->exists();
    }

    /**
     * Exclure un élève (statut = EXCLU).
     */
    public function desactiver(Inscription $inscription): void
    {
        $inscription->update(['statut_inscription' => 'EXCLU']);
    }
}