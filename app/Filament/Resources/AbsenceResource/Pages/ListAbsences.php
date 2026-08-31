<?php

namespace App\Filament\Resources\AbsenceResource\Pages;

use App\Filament\Resources\AbsenceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAbsences extends ListRecords
{
    protected static string $resource = AbsenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nouvelle absence'),
            Actions\Action::make('import')
                ->label('Importer CSV absences')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(\App\Filament\Pages\ImportAbsences::getUrl()),
        ];
    }
}
