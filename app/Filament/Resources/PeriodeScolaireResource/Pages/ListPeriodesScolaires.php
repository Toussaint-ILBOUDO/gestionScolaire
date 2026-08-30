<?php

namespace App\Filament\Resources\PeriodeScolaireResource\Pages;

use App\Filament\Resources\PeriodeScolaireResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPeriodesScolaires extends ListRecords
{
    protected static string $resource = PeriodeScolaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
