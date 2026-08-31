<?php

namespace App\Filament\Resources\EvaluationResource\Pages;

use App\Filament\Resources\EvaluationResource;
use App\Services\EcoleContext;
use Filament\Resources\Pages\CreateRecord;

class CreateEvaluation extends CreateRecord
{
    protected static string $resource = EvaluationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        abort_unless(EcoleContext::get() !== null, 403, 'Aucune école active pour créer une évaluation.');

        $data['ecole_id'] = EcoleContext::get();
        $data['cree_par_user_id'] = auth()->id();

        return $data;
    }
}