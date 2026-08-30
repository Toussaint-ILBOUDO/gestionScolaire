<?php

namespace App\Filament\Resources\PeriodeScolaireResource\Pages;

use App\Filament\Resources\PeriodeScolaireResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\Traits\ProtectsScopedRecord;

class EditPeriodeScolaire extends EditRecord
{
    use ProtectsScopedRecord;

    protected static string $resource = PeriodeScolaireResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
