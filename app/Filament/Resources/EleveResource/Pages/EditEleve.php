<?php

namespace App\Filament\Resources\EleveResource\Pages;

use App\Filament\Resources\EleveResource;
use App\Filament\Resources\Traits\ProtectsScopedRecord;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEleve extends EditRecord
{
    protected static string $resource = EleveResource::class;

    use ProtectsScopedRecord;

    protected function afterSave(): void
    {
        $eleve = $this->record;

        $photo = $this->data['photo'] ?? null;
        if (is_string($photo) && $photo !== '') {
            app(\App\Services\EleveService::class)->uploaderPhotoDepuisDisque($eleve, $photo);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}