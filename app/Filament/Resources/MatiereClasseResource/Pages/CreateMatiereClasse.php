<?php

namespace App\Filament\Resources\MatiereClasseResource\Pages;

use App\Filament\Resources\MatiereClasseResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateMatiereClasse extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = MatiereClasseResource::class;
}
