<?php

namespace App\Filament\Resources\ClasseResource\Pages;

use App\Filament\Resources\ClasseResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateClasse extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = ClasseResource::class;
}
