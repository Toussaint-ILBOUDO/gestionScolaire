<?php

namespace App\Filament\Resources\EleveResource\Pages;

use App\Filament\Resources\EleveResource;
use App\Models\AnneeScolaire;
use App\Services\InscriptionService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Log;

class CreateEleve extends CreateRecord
{
    protected static string $resource = EleveResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ecole_id'] = \App\Services\EcoleContext::get();

        return $data;
    }

    protected function afterCreate(): void
    {
        $eleve = $this->record;

        $photo = $this->data['photo'] ?? null;
        if (is_string($photo) && $photo !== '') {
            app(\App\Services\EleveService::class)->uploaderPhotoDepuisDisque($eleve, $photo);
        }

        $classeId = $this->data['classe_id'] ?? null;
        if (!empty($classeId)) {
            $anneeActive = AnneeScolaire::where('ecole_id', $eleve->ecole_id)
                ->where('est_active', true)
                ->first();

            if ($anneeActive) {
                try {
                    app(InscriptionService::class)->inscrire(
                        $eleve,
                        $classeId,
                        $anneeActive->id,
                        $eleve->ecole_id,
                        $this->data['date_inscription'] ?? null
                    );
                } catch (\InvalidArgumentException $e) {
                    Log::warning('Inscription rapide échouée : ' . $e->getMessage());

                    Notification::make()
                        ->title('Inscription rapide non réalisée')
                        ->body($e->getMessage())
                        ->warning()
                        ->send();
                }
            } else {
                Notification::make()
                    ->title('Aucune année scolaire active')
                    ->body('L\'élève a été créé, mais aucune inscription n\'a été réalisée : activez une année scolaire.')
                    ->warning()
                    ->send();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}