<?php

namespace App\Filament\Resources\PersonneAContacterResource\Pages;

use App\Filament\Resources\PersonneAContacterResource;
use App\Models\Eleve;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPersonneAContacter extends EditRecord
{
    protected static string $resource = PersonneAContacterResource::class;

    protected function mutateFormDataForSave(array $data): array
    {
        $data['ecole_id'] = $this->record->ecole_id;

        $eleve = Eleve::where('ecole_id', $data['ecole_id'])
            ->whereKey($data['eleve_id'] ?? null)
            ->exists();

        abort_unless($eleve, 422, "Cet élève n'est pas rattaché à votre école.");

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}