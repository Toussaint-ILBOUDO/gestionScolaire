<?php

namespace App\Filament\Resources\Traits;

/**
 * Garantit qu'un enregistrement tenant ne change jamais d'école
 * lors de la modification : ecole_id reprend toujours la valeur
 * du record existant, quelles que soient les données soumises.
 */
trait ProtectsScopedRecord
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataForSave(array $data): array
    {
        $data['ecole_id'] = $this->record->ecole_id;

        return $data;
    }
}