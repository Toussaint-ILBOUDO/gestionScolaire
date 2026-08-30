<?php

namespace App\Filament\Resources\MatiereClasseResource\Pages;

use App\Filament\Resources\MatiereClasseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\Traits\ProtectsScopedRecord;

class EditMatiereClasse extends EditRecord
{
    use ProtectsScopedRecord;

    protected static string $resource = MatiereClasseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
