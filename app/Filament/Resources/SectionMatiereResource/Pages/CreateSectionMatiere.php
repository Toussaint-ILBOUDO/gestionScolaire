<?php

namespace App\Filament\Resources\SectionMatiereResource\Pages;

use App\Filament\Resources\SectionMatiereResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateSectionMatiere extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = SectionMatiereResource::class;
}
