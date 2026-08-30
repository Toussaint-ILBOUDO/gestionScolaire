<?php

namespace App\Filament\Resources\Traits;

use App\Services\EcoleContext;

/**
 * Force l'attribution de ecole_id à partir du contexte courant
 * lors de la création d'un enregistrement tenant.
 *
 * Empêche un admin-ecole d'injecter un ecole_id d'une autre école.
 */
trait CreatesScopedRecord
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $ecoleId = EcoleContext::get() ?? auth()->user()?->ecole_id;

        abort_unless($ecoleId !== null, 403, 'Aucune école active pour créer cet enregistrement.');

        $data['ecole_id'] = $ecoleId;

        return $data;
    }
}