<?php

namespace App\Filament\Resources\AnneeScolaireResource\Pages;

use App\Filament\Resources\AnneeScolaireResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateAnneeScolaire extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = AnneeScolaireResource::class;
}
