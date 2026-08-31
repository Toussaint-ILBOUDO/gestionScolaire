<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\MatiereClasse;
use App\Models\Note;
use App\Models\PeriodeScolaire;
use Illuminate\Support\Facades\DB;

/**
 * Service central de la saisie des notes (grille D1/D2/Compo).
 *
 * Il garantit que les trois évaluations (DEVOIR_1, DEVOIR_2, COMPOSITION)
 * existent pour un couple (classe, période, matière-classe), charge les
 * lignes de la grille et persiste les notes de façon transactionnelle.
 */
class NoteService
{
    /**
     * Résout la matière-classe sinon null, en vérifiant l'isolation par école.
     */
    public function matiereClasse(int $matiereClasseId, int $ecoleId): ?MatiereClasse
    {
        return MatiereClasse::query()
            ->where('ecole_id', $ecoleId)
            ->find($matiereClasseId);
    }

    /**
     * Crée les trois évaluations manquantes (D1, D2, Compo) pour la grille.
     *
     * @return array<string, Evaluation> indexé par type (DEVOIR_1…)
     */
    public function assurerEvaluations(
        int $classeId,
        int $periodeId,
        int $matiereClasseId,
        int $anneeId,
        ?int $saisiParUserId = null,
    ): array {
        $evaluations = [];

        foreach (Evaluation::types() as $type) {
            $evaluation = Evaluation::where('ecole_id', EcoleContext::get())
                ->where('annee_scolaire_id', $anneeId)
                ->where('periode_scolaire_id', $periodeId)
                ->where('classe_id', $classeId)
                ->where('matiere_classe_id', $matiereClasseId)
                ->where('type_evaluation', $type)
                ->orderBy('id')
                ->first();

            if ($evaluation === null) {
                $evaluation = Evaluation::create([
                    'ecole_id' => EcoleContext::get(),
                    'annee_scolaire_id' => $anneeId,
                    'periode_scolaire_id' => $periodeId,
                    'classe_id' => $classeId,
                    'matiere_classe_id' => $matiereClasseId,
                    'type_evaluation' => $type,
                    'titre' => match ($type) {
                        Evaluation::TYPE_DEVOIR_1 => 'Devoir 1',
                        Evaluation::TYPE_DEVOIR_2 => 'Devoir 2',
                        Evaluation::TYPE_COMPOSITION => 'Composition',
                        default => null,
                    },
                    'note_maximale' => 20,
                    'date_evaluation' => now()->toDateString(),
                    'statut_evaluation' => Evaluation::STATUT_OUVERTE,
                    'cree_par_user_id' => $saisiParUserId ?? auth()->id(),
                ]);
            }

            $evaluations[$type] = $evaluation;
        }

        return $evaluations;
    }

    /**
     * Lignes de la grille de saisie pour une classe/période/matière.
     *
     * @return list<array<string, mixed>>
     */
    public function lignes(int $classeId, int $periodeId, int $matiereClasseId, int $anneeId): array
    {
        $inscriptions = Inscription::where('ecole_id', EcoleContext::get())
            ->where('annee_scolaire_id', $anneeId)
            ->where('classe_id', $classeId)
            ->where('statut_inscription', 'ACTIF')
            ->with('eleve')
            ->orderBy('numero_matricule_local')
            ->get();

        $evaluations = $this->assurerEvaluations($classeId, $periodeId, $matiereClasseId, $anneeId);

        $notes = Note::where('ecole_id', EcoleContext::get())
            ->whereIn('evaluation_id', array_column($evaluations, 'id'))
            ->whereIn('inscription_id', $inscriptions->pluck('id'))
            ->get()
            ->keyBy(fn (Note $n): string => $n->evaluation_id . '-' . $n->inscription_id);

        return $inscriptions->map(function (Inscription $inscription) use ($notes, $evaluations): array {
            $eleve = $inscription->eleve;

            $note = fn (string $type): ?Note => $notes->get(
                ($evaluations[$type]->id ?? null) . '-' . $inscription->id
            );

            return [
                'inscription_id' => $inscription->id,
                'matricule' => $inscription->numero_matricule_local,
                'nom' => $eleve?->nom,
                'prenom' => $eleve?->prenom,
                'photo' => $eleve?->getFirstMediaUrl('photos_eleves') ?: null,
                'd1' => $this->valeurGrille($note(Evaluation::TYPE_DEVOIR_1)),
                'd2' => $this->valeurGrille($note(Evaluation::TYPE_DEVOIR_2)),
                'compo' => $this->valeurGrille($note(Evaluation::TYPE_COMPOSITION)),
                'dispense' => $this->estDispense($note(Evaluation::TYPE_DEVOIR_1)),
            ];
        })->values()->all();
    }

    /**
     * Enregistre la grille de façon transactionnelle (auto-création des évaluations manquantes).
     *
     * @param  list<array<string, mixed>>  $lignes  données soumises par la grille
     * @return array{ok: int, erreurs: list<string>}
     */
    public function enregistrer(
        array $lignes,
        int $classeId,
        int $periodeId,
        int $matiereClasseId,
        int $anneeId,
        ?int $saisiParUserId = null,
    ): array {
        $ecoleId = EcoleContext::get();
        $saisiPar = $saisiParUserId ?? auth()->id();

        return DB::transaction(function () use (
            $lignes,
            $classeId,
            $periodeId,
            $matiereClasseId,
            $anneeId,
            $saisiPar,
            $ecoleId,
        ): array {
            $evaluations = $this->assurerEvaluations($classeId, $periodeId, $matiereClasseId, $anneeId, $saisiPar);

            $ok = 0;
            $erreurs = [];

            foreach ($lignes as $ligne) {
                [$resultats, $erreur] = $this->exprimerLigne($ligne);

                if ($erreur !== null) {
                    $erreurs[] = $erreur;
                    continue;
                }

                foreach ($resultats as $type => $etat) {
                    $this->sauverNote(
                        $evaluations[$type],
                        (int) $ligne['inscription_id'],
                        $etat['statut'],
                        $etat['valeur'],
                        $anneeId,
                        $classeId,
                        $ecoleId,
                        $saisiPar,
                    );
                }

                $ok++;
            }

            return ['ok' => $ok, 'erreurs' => $erreurs];
        });
    }

    /**
     * Exprime une ligne de grille en états par type d'évaluation.
     *
     * - Dispensé → chaque type passe en DISPENSE (valeur NULL).
     * - Cellule vierge → état "à effacer" (PRESENT avec valeur NULL).
     * - Cellule remplie → validation 0-20, pas de 0,25.
     *
     * @return array{0: array<string, array{statut: string, valeur: ?float}>, 1: ?string}
     */
    protected function exprimerLigne(array $ligne): array
    {
        $dispense = filter_var($ligne['dispense'] ?? false, FILTER_VALIDATE_BOOL);

        $types = [
            Evaluation::TYPE_DEVOIR_1 => ['cle' => 'd1', 'libelle' => 'Devoir 1'],
            Evaluation::TYPE_DEVOIR_2 => ['cle' => 'd2', 'libelle' => 'Devoir 2'],
            Evaluation::TYPE_COMPOSITION => ['cle' => 'compo', 'libelle' => 'Composition'],
        ];

        $resultats = [];

        foreach ($types as $type => $meta) {
            if ($dispense) {
                $resultats[$type] = ['statut' => 'DISPENSE', 'valeur' => null];
                continue;
            }

            $texte = trim((string) ($ligne[$meta['cle']] ?? ''));

            if ($texte === '') {
                $resultats[$type] = ['statut' => 'PRESENT', 'valeur' => null];
                continue;
            }

            $parse = $this->parserValeur($texte, $ligne, $meta['libelle']);

            if ($parse['erreur'] !== null) {
                return [[], $parse['erreur']];
            }

            $resultats[$type] = ['statut' => 'PRESENT', 'valeur' => $parse['valeur']];
        }

        return [$resultats, null];
    }

    /**
     * @return array{erreur: ?string, valeur: ?float}
     */
    protected function parserValeur(mixed $brut, array $ligne, string $libelle): array
    {
        $texte = trim((string) $brut);

        if ($texte === '') {
            return ['erreur' => sprintf('Note %s manquante pour %s %s (%s).', $libelle, $ligne['prenom'] ?? '', $ligne['nom'] ?? '', $ligne['matricule'] ?? ''), 'valeur' => null];
        }

        $valeur = $this->normaliserDecimale($texte);

        if ($valeur === null || $valeur < 0 || $valeur > 20) {
            return ['erreur' => sprintf('Note %s invalide « %s » : valeur hors 0-20 pour %s %s (%s).', $libelle, $texte, $ligne['prenom'] ?? '', $ligne['nom'] ?? '', $ligne['matricule'] ?? ''), 'valeur' => null];
        }

        if ((int) round($valeur * 100) % 25 !== 0) {
            return ['erreur' => sprintf('Note %s invalide « %s » : le pas doit être de 0,25 pour %s %s (%s).', $libelle, $texte, $ligne['prenom'] ?? '', $ligne['nom'] ?? '', $ligne['matricule'] ?? ''), 'valeur' => null];
        }

        return ['erreur' => null, 'valeur' => $valeur];
    }

    protected function normaliserDecimale(string $texte): ?float
    {
        $texte = str_replace(',', '.', trim($texte));

        if (! is_numeric($texte)) {
            return null;
        }

        return (float) $texte;
    }

    protected function sauverNote(
        Evaluation $evaluation,
        int $inscriptionId,
        string $statut,
        ?float $valeur,
        int $anneeId,
        int $classeId,
        int $ecoleId,
        int $saisiParUserId,
    ): void {
        if ($statut === 'PRESENT' && $valeur === null) {
            // Cellule vierge, non dispensé : on supprime la note existante
            // (hard delete pour ne pas heurter la contrainte UNIQUE de la table).
            Note::where('ecole_id', $ecoleId)
                ->where('evaluation_id', $evaluation->id)
                ->where('inscription_id', $inscriptionId)
                ->withTrashed()
                ->forceDelete();

            return;
        }

        Note::updateOrCreate(
            [
                'evaluation_id' => $evaluation->id,
                'inscription_id' => $inscriptionId,
            ],
            [
                'ecole_id' => $ecoleId,
                'annee_scolaire_id' => $anneeId,
                'classe_id' => $classeId,
                'statut_presence' => $statut,
                'valeur_note' => $statut === 'DISPENSE' ? null : $valeur,
                'saisi_par_user_id' => $saisiParUserId,
            ],
        );
    }

    protected function valeurGrille(?Note $note): ?string
    {
        if ($note === null || $note->statut_presence === 'DISPENSE') {
            return null;
        }

        return $note->valeur_note !== null ? (string) (float) $note->valeur_note : null;
    }

    protected function estDispense(?Note $note): bool
    {
        return $note !== null && $note->statut_presence === 'DISPENSE';
    }
}