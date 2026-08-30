<?php

namespace App\Filament\Resources\NiveauResource\Pages;

use App\Filament\Resources\NiveauResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateNiveau extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = NiveauResource::class;
}
