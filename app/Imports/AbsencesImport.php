<?php

namespace App\Imports;

use App\Imports\Concerns\ParseCsvValue;
use App\Models\Absence;
use App\Models\Inscription;
use App\Models\PeriodeScolaire;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Import CSV des absences.
 *
 * Format : matricule_local;date;heures;justifiee;motif
 * - date : JJ/MM/AAAA ;
 * - justifiee : OUI ou NON.
 * La période scolaire d'affectation est déduite de la date d'absence.
 */
class AbsencesImport implements ToCollection, WithHeadingRow, WithValidation, WithMapping, WithChunkReading
{
    use ParseCsvValue;

    public function chunkSize(): int
    {
        return 100;
    }

    protected int $ecoleId;

    protected int $anneeId;

    protected array $errors = [];

    protected int $lignesOk = 0;

    protected int $lignesKo = 0;

    public function __construct(int $ecoleId, int $anneeId)
    {
        $this->ecoleId = $ecoleId;
        $this->anneeId = $anneeId;
    }

    public function map($row): array
    {
        return array_map(static fn ($value) => $value === null ? null : (string) $value, $row);
    }

    public function rules(): array
    {
        return [
            'matricule_local' => 'required|string',
            'date' => 'required',
            'heures' => 'required',
            'justifiee' => 'required|string',
            'motif' => 'nullable|string',
        ];
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $ligneNum = $index + 2;
            $row = $row instanceof \Illuminate\Support\Collection ? $row->all() : (array) $row;

            try {
                $this->traiterLigne($row);
                $this->lignesOk++;
            } catch (\Exception $e) {
                $this->lignesKo++;
                $this->errors[] = "Ligne {$ligneNum}: {$e->getMessage()}";
            }
        }
    }

    protected function traiterLigne(array $row): void
    {
        $inscription = Inscription::where('ecole_id', $this->ecoleId)
            ->where('annee_scolaire_id', $this->anneeId)
            ->where('numero_matricule_local', trim((string) $row['matricule_local']))
            ->first();

        if ($inscription === null) {
            throw new \InvalidArgumentException("Matricule '{$row['matricule_local']}' introuvable pour l'année en cours.");
        }

        $dateAbsence = $this->parserDate((string) $row['date']);

        $heures = $this->normaliserDecimale($row['heures']);

        if ($heures === null || $heures <= 0) {
            throw new \InvalidArgumentException("Durée invalide '{$row['heures']}' : nombre d'heures strictement positif requis.");
        }

        $estJustifiee = $this->parserJustifiee((string) $row['justifiee']);

        $periode = PeriodeScolaire::where('ecole_id', $this->ecoleId)
            ->where('annee_scolaire_id', $this->anneeId)
            ->whereDate('date_debut', '<=', $dateAbsence)
            ->whereDate('date_fin', '>=', $dateAbsence)
            ->first();

        if ($periode === null) {
            throw new \InvalidArgumentException("La date '{$row['date']}' n'appartient à aucune période scolaire de l'année en cours.");
        }

        Absence::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'periode_scolaire_id' => $periode->id,
            'inscription_id' => $inscription->id,
            'date_absence' => $dateAbsence,
            'est_justifiee' => $estJustifiee,
            'motif' => filled($row['motif'] ?? null) ? trim((string) $row['motif']) : null,
            'nombre_heures' => $heures,
        ]);
    }

    protected function parserJustifiee(string $saisie): bool
    {
        $normalise = mb_strtoupper(trim($saisie));

        return match ($normalise) {
            'OUI' => true,
            'NON' => false,
            default => throw new \InvalidArgumentException("Justifiée invalide '{$saisie}' : attendu OUI ou NON."),
        };
    }

    public function getErreurs(): array
    {
        return $this->errors;
    }

    public function getLignesOk(): int
    {
        return $this->lignesOk;
    }

    public function getLignesKo(): int
    {
        return $this->lignesKo;
    }
}