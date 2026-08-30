<?php

namespace App\Filament\Resources\InscriptionResource\Pages;

use App\Filament\Resources\InscriptionResource;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Services\EcoleContext;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Filament\Resources\Pages\CreateRecord;

class CreateInscription extends CreateRecord
{
    protected static string $resource = InscriptionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $ecoleId = EcoleContext::get() ?? auth()->user()?->ecole_id;

        abort_unless($ecoleId !== null, 403, 'Aucune école active pour créer cet enregistrement.');

        $data['ecole_id'] = $ecoleId;

        $eleveExiste = Eleve::where('ecole_id', $ecoleId)
            ->whereKey($data['eleve_id'] ?? null)
            ->exists();
        abort_unless($eleveExiste, 422, "Cet élève n'est pas rattaché à votre école.");

        $classeExiste = Classe::where('ecole_id', $ecoleId)
            ->whereKey($data['classe_id'] ?? null)
            ->exists();
        abort_unless($classeExiste, 422, "Cette classe n'est pas rattachée à votre école.");

        $anneeActive = AnneeScolaire::where('ecole_id', $ecoleId)
            ->where('est_active', true)
            ->first();
        abort_unless($anneeActive !== null, 422, 'Aucune année scolaire active pour votre école.');

        $data['annee_scolaire_id'] = $anneeActive->id;

        $inscriptionService = app(InscriptionService::class);

        if ($inscriptionService->verifierUnicite($data['eleve_id'], $data['annee_scolaire_id'])) {
            abort(422, 'Cet élève est déjà inscrit pour cette année scolaire.');
        }

        $data['numero_matricule_local'] = app(EleveService::class)->genererMatricule(
            $ecoleId,
            $data['annee_scolaire_id']
        );

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}