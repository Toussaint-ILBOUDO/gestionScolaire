<?php

namespace App\Imports;

use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\PersonneAContacter;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithValidation;

class EleveImport implements ToCollection, WithHeadingRow, WithValidation, WithMapping
{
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
        // Maatwebsite peut livrer des cellules numériques (téléphone…), or les
        // règles de validation exigent des chaînes. Le mapping s'applique
        // AVANT la validation WithValidation.
        return array_map(
            static fn ($value) => $value === null ? null : (string) $value,
            $row
        );
    }

    public function rules(): array
    {
        return [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            // Le format est contrôlé par parserDate() (JJ/MM/AAAA ou AAAA-MM-JJ),
            // pour un message d'erreur par ligne beaucoup plus lisible.
            'date_naissance' => 'required',
            'lieu_naissance' => 'required|string|max:255',
            'sexe' => 'required|in:M,F',
            'nationalite' => 'required|string|max:255',
            'classe' => 'required|string|max:255',
            'nom_parent' => 'nullable|string|max:255',
            'telephone_parent' => 'nullable|string|max:20',
            'email_parent' => 'nullable|email|max:255',
            'relation_parent' => 'nullable|in:PERE,MERE,TUTEUR,AUTRE',
            'adresse' => 'nullable|string|max:500',
        ];
    }

    public function collection(Collection $rows): void
    {
        $eleveService = app(EleveService::class);
        $inscriptionService = app(InscriptionService::class);

        foreach ($rows as $index => $row) {
            $ligneNum = $index + 2;

            $row = $row instanceof \Illuminate\Support\Collection ? $row->all() : (array) $row;

            try {
                $this->traiterLigne($row, $eleveService, $inscriptionService);
                $this->lignesOk++;
            } catch (\Exception $e) {
                $this->lignesKo++;
                $this->errors[] = "Ligne {$ligneNum}: {$e->getMessage()}";
            }
        }
    }

    protected function traiterLigne(array $row, EleveService $eleveService, InscriptionService $inscrire): void
    {
        $dateNaissance = $this->parserDate($row['date_naissance']);

        $eleve = $eleveService->creer([
            'nom' => $row['nom'],
            'prenom' => $row['prenom'],
            'date_naissance' => $dateNaissance,
            'lieu_naissance' => $row['lieu_naissance'],
            'sexe' => $row['sexe'],
            'nationalite' => $row['nationalite'],
            'adresse_residence' => $row['adresse'] ?? null,
        ], $this->ecoleId);

        if (!empty($row['nom_parent']) && !empty($row['telephone_parent'])) {
            PersonneAContacter::create([
                'ecole_id' => $this->ecoleId,
                'eleve_id' => $eleve->id,
                'nom' => $row['nom_parent'],
                'prenom' => '',
                'relation' => $row['relation_parent'] ?? 'AUTRE',
                'telephone_principal' => $row['telephone_parent'],
                'email' => $row['email_parent'] ?? null,
                'adresse' => $row['adresse'] ?? null,
                'est_representant_legal' => true,
                'est_contact_urgence' => true,
                'ordre_priorite' => 1,
            ]);
        }

        $classe = Classe::where('ecole_id', $this->ecoleId)
            ->where('nom_classe', $row['classe'])
            ->first();

        if (!$classe) {
            throw new \Exception("Classe '{$row['classe']}' introuvable.");
        }

        $inscrire->inscrire($eleve, $classe->id, $this->anneeId, $this->ecoleId);
    }

    protected function parserDate(string $date): string
    {
        $date = trim($date);

        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
            $parsee = \Carbon\Carbon::createFromFormat('d/m/Y', $date);

            // Carbon déborde silencieusement (31/11 → 01/12) : on vérifie la
            // cohérence en formatant à nouveau la date obtenue.
            if ($parsee->format('d/m/Y') !== $date) {
                throw new \Exception("Date invalide: '{$date}'.");
            }

            return $parsee->format('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        throw new \Exception("Format de date invalide: '{$date}'. Utilisez JJ/MM/AAAA ou AAAA-MM-JJ.");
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
