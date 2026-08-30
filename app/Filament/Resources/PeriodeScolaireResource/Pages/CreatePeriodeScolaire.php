<?php

namespace App\Filament\Resources\PeriodeScolaireResource\Pages;

use App\Filament\Resources\PeriodeScolaireResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreatePeriodeScolaire extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = PeriodeScolaireResource::class;
}
