<?php

namespace App\Filament\Resources\AbsenceResource\Pages;

use App\Filament\Resources\AbsenceResource;
use App\Filament\Resources\Traits\CreatesScopedRecord;
use Filament\Resources\Pages\CreateRecord;

class CreateAbsence extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = AbsenceResource::class;
}
