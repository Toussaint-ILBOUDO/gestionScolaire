<?php

namespace App\Filament\Resources\MatiereClasseResource\Pages;

use App\Filament\Resources\MatiereClasseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMatiereClasses extends ListRecords
{
    protected static string $resource = MatiereClasseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
