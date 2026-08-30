<?php

namespace App\Filament\Resources\MatiereResource\Pages;

use App\Filament\Resources\MatiereResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateMatiere extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = MatiereResource::class;
}
