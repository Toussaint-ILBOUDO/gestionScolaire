<?php

namespace App\Services;

use App\Models\Eleve;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class EleveService
{
    /**
     * Créer un élève avec ecole_id automatiquement défini.
     */
    public function creer(array $data, int $ecoleId): Eleve
    {
        return DB::transaction(function () use ($data, $ecoleId) {
            return Eleve::create(array_merge($data, [
                'ecole_id' => $ecoleId,
            ]));
        });
    }

    /**
     * Mettre à jour un élève.
     */
    public function mettreAJour(Eleve $eleve, array $data): Eleve
    {
        $eleve->update($data);
        return $eleve->fresh();
    }

    /**
     * Soft delete d'un élève.
     */
    public function supprimer(Eleve $eleve): void
    {
        $eleve->delete();
    }

    /**
     * Générer un matricule unique : {annee}{seq_4chiffres}
     * Ex: 20250001, 20250002...
     */
    public function genererMatricule(int $ecoleId, int $anneeId): string
    {
        $annee = \App\Models\AnneeScolaire::query()
            ->where('ecole_id', $ecoleId)
            ->find($anneeId);

        if ($annee === null) {
            throw new \InvalidArgumentException("Cette année scolaire n'appartient pas à l'école demandée.");
        }

        $prefixe = substr($annee->libelle, 0, 4);

        $dernierMatricule = \App\Models\Inscription::where('ecole_id', $ecoleId)
            ->where('annee_scolaire_id', $anneeId)
            ->orderByDesc('numero_matricule_local')
            ->value('numero_matricule_local');

        if ($dernierMatricule) {
            $sequence = (int) substr($dernierMatricule, -4) + 1;
        } else {
            $sequence = 1;
        }

        return $prefixe . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Uploader une photo pour un élève (Spatie Media Library).
     * Collection : "photos_eleves"
     */
    public function uploaderPhoto(Eleve $eleve, UploadedFile $file): void
    {
        $eleve->clearMediaCollection('photos_eleves');
        $eleve->addMedia($file)
            ->withResponsiveImages()
            ->toMediaCollection('photos_eleves');
    }

    /**
     * Attacher une photo déjà stockée sur le disque (path relatif au disque public).
     * Utilisé pour les uploads Filament (FileUpload).
     */
    public function uploaderPhotoDepuisDisque(Eleve $eleve, string $chemin): void
    {
        $eleve->clearMediaCollection('photos_eleves');
        $eleve->addMediaFromDisk($chemin, 'public')
            ->withResponsiveImages()
            ->toMediaCollection('photos_eleves');
    }

    /**
     * Supprimer la photo d'un élève.
     */
    public function supprimerPhoto(Eleve $eleve): void
    {
        $eleve->clearMediaCollection('photos_eleves');
    }
}
