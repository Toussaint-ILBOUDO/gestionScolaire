<?php

namespace App\Filament\Resources\EvaluationResource\Pages;

use App\Filament\Resources\EvaluationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEvaluations extends ListRecords
{
    protected static string $resource = EvaluationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nouvelle évaluation'),
            Actions\Action::make('saisie')
                ->label('Saisie des notes')
                ->icon('heroicon-o-pencil-square')
                ->url(\App\Filament\Pages\SaisieNotes::getUrl()),
            Actions\Action::make('import_notes')
                ->label('Importer CSV notes')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(\App\Filament\Pages\ImportNotes::getUrl()),
        ];
    }
}
