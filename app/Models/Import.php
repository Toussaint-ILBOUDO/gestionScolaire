<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Import extends Model
{
    use HasFactory, BelongsToEcole;

    protected $fillable = [
        'ecole_id',
        'type',
        'nom_fichier',
        'statut',
        'total_lignes',
        'lignes_ok',
        'lignes_ko',
        'message_erreur',
        'importe_par_user_id',
    ];

    protected function casts(): array
    {
        return [
            'total_lignes' => 'integer',
            'lignes_ok' => 'integer',
            'lignes_ko' => 'integer',
        ];
    }

    public function importePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'importe_par_user_id');
    }
}
