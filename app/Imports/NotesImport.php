<?php

namespace App\Imports;

use App\Imports\Concerns\ParseCsvValue;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\MatiereClasse;
use App\Models\Note;
use App\Models\PeriodeScolaire;
use App\Services\NoteService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Import CSV des notes.
 *
 * Format : matricule_local;matiere;trimestre;D1;D2;compo
 * - matière identifiée par code_matiere ou libelle_court ;
 * - trimestre par numero_ordre (1, 2, 3) ou libellé (« T1 », « Trimestre 1 »…).
 *
 * Les évaluations D1/D2/Compo manquantes sont créées automatiquement
 * (reprise de la grille de saisie via NoteService).
 */
class NotesImport implements ToCollection, WithHeadingRow, WithValidation, WithMapping, WithChunkReading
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
            'matiere' => 'required|string',
            'trimestre' => 'required|string',
            'd1' => 'nullable',
            'd2' => 'nullable',
            'compo' => 'nullable',
        ];
    }

    public function collection(Collection $rows): void
    {
        $noteService = app(NoteService::class);

        foreach ($rows as $index => $row) {
            $ligneNum = $index + 2;
            $row = $row instanceof \Illuminate\Support\Collection ? $row->all() : (array) $row;

            try {
                $this->traiterLigne($row, $noteService);
                $this->lignesOk++;
            } catch (\Exception $e) {
                $this->lignesKo++;
                $this->errors[] = "Ligne {$ligneNum}: {$e->getMessage()}";
            }
        }
    }

    protected function traiterLigne(array $row, NoteService $noteService): void
    {
        $inscription = Inscription::where('ecole_id', $this->ecoleId)
            ->where('annee_scolaire_id', $this->anneeId)
            ->where('numero_matricule_local', trim((string) $row['matricule_local']))
            ->first();

        if ($inscription === null) {
            throw new \InvalidArgumentException("Matricule '{$row['matricule_local']}' introuvable pour l'année en cours.");
        }

        $matiereClasse = $this->resoudreMatiere($row['matiere'], $inscription);
        $periode = $this->resoudreTrimestre($row['trimestre']);

        $donnees = [
            'd1' => $this->validerNote($row['d1'] ?? null),
            'd2' => $this->validerNote($row['d2'] ?? null),
            'compo' => $this->validerNote($row['compo'] ?? null),
        ];

        $evaluations = $noteService->assurerEvaluations(
            $inscription->classe_id,
            $periode->id,
            $matiereClasse->id,
            $this->anneeId,
        );

        foreach ([
            Evaluation::TYPE_DEVOIR_1 => 'd1',
            Evaluation::TYPE_DEVOIR_2 => 'd2',
            Evaluation::TYPE_COMPOSITION => 'compo',
        ] as $type => $cle) {
            $valeur = $donnees[$cle];

            if ($valeur === null) {
                continue;
            }

            Note::updateOrCreate(
                [
                    'evaluation_id' => $evaluations[$type]->id,
                    'inscription_id' => $inscription->id,
                ],
                [
                    'ecole_id' => $this->ecoleId,
                    'annee_scolaire_id' => $this->anneeId,
                    'classe_id' => $inscription->classe_id,
                    'statut_presence' => 'PRESENT',
                    'valeur_note' => $valeur,
                    'saisi_par_user_id' => auth()->id(),
                ],
            );
        }
    }

    protected function resoudreMatiere(string $saisie, Inscription $inscription): MatiereClasse
    {
        $saisie = trim($saisie);

        $matiere = \App\Models\Matiere::where('ecole_id', $this->ecoleId)
            ->where(function ($q) use ($saisie) {
                $q->where('code_matiere', $saisie)
                    ->orWhere('libelle_court', $saisie);
            })
            ->first();

        if ($matiere === null) {
            throw new \InvalidArgumentException("Matière '{$saisie}' introuvable (code_matiere ou libelle_court).");
        }

        $matiereClasse = MatiereClasse::where('ecole_id', $this->ecoleId)
            ->where('annee_scolaire_id', $this->anneeId)
            ->where('classe_id', $inscription->classe_id)
            ->where('matiere_id', $matiere->id)
            ->first();

        if ($matiereClasse === null) {
            throw new \InvalidArgumentException("La matière '{$saisie}' n'est pas associée à la classe {$inscription->classe?->nom_classe}.");
        }

        return $matiereClasse;
    }

    protected function resoudreTrimestre(string $saisie): PeriodeScolaire
    {
        $saisie = trim($saisie);

        $numeroOrdre = match (true) {
            $saisie === '1' || strtoupper($saisie) === 'T1' => 1,
            $saisie === '2' || strtoupper($saisie) === 'T2' => 2,
            $saisie === '3' || strtoupper($saisie) === 'T3' => 3,
            default => null,
        };

        $periode = null;

        if ($numeroOrdre !== null) {
            $periode = PeriodeScolaire::where('ecole_id', $this->ecoleId)
                ->where('annee_scolaire_id', $this->anneeId)
                ->where('numero_ordre', $numeroOrdre)
                ->first();
        }

        if ($periode === null) {
            $periode = PeriodeScolaire::where('ecole_id', $this->ecoleId)
                ->where('annee_scolaire_id', $this->anneeId)
                ->whereRaw('LOWER(libelle) = ?', [mb_strtolower($saisie)])
                ->first();
        }

        if ($periode === null) {
            throw new \InvalidArgumentException("Trimestre '{$saisie}' introuvable. Utilisez 1, 2, 3 (ou T1, T2, T3).");
        }

        return $periode;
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