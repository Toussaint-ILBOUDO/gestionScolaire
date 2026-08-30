<?php

namespace App\Filament\Resources\SectionMatiereResource\Pages;

use App\Filament\Resources\SectionMatiereResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\Traits\ProtectsScopedRecord;

class EditSectionMatiere extends EditRecord
{
    use ProtectsScopedRecord;

    protected static string $resource = SectionMatiereResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
