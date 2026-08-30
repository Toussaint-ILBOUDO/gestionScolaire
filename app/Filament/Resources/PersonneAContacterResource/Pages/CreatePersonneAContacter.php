<?php

namespace App\Filament\Resources\PersonneAContacterResource\Pages;

use App\Filament\Resources\PersonneAContacterResource;
use App\Models\Eleve;
use App\Models\PersonneAContacter;
use App\Services\EcoleContext;
use Filament\Resources\Pages\CreateRecord;

class CreatePersonneAContacter extends CreateRecord
{
    protected static string $resource = PersonneAContacterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $ecoleId = EcoleContext::get() ?? auth()->user()?->ecole_id;

        abort_unless($ecoleId !== null, 403, 'Aucune école active pour créer cet enregistrement.');

        $eleve = Eleve::where('ecole_id', $ecoleId)
            ->whereKey($data['eleve_id'] ?? null)
            ->first();

        abort_unless($eleve !== null, 422, "Cet élève n'est pas rattaché à votre école.");

        $data['ecole_id'] = $ecoleId;

        if (empty($data['ordre_priorite'])) {
            $data['ordre_priorite'] = (PersonneAContacter::where('eleve_id', $eleve->id)
                ->max('ordre_priorite') ?? 0) + 1;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}