<?php

namespace App\Filament\Resources\SectionMatiereResource\Pages;

use App\Filament\Resources\SectionMatiereResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSectionMatieres extends ListRecords
{
    protected static string $resource = SectionMatiereResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
