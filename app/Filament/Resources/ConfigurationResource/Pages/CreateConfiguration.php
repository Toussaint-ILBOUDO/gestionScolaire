<?php

namespace App\Filament\Resources\ConfigurationResource\Pages;

use App\Filament\Resources\ConfigurationResource;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\Traits\CreatesScopedRecord;

class CreateConfiguration extends CreateRecord
{
    use CreatesScopedRecord;

    protected static string $resource = ConfigurationResource::class;
}
