<?php

namespace App\Filament\Resources\PersonneAContacterResource\Pages;

use App\Filament\Resources\PersonneAContacterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPersonnesAContacter extends ListRecords
{
    protected static string $resource = PersonneAContacterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
