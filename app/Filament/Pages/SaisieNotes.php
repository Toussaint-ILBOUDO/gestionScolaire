<?php

namespace App\Filament\Pages;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Evaluation;
use App\Models\MatiereClasse;
use App\Models\PeriodeScolaire;
use App\Services\EcoleContext;
use App\Services\NoteService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * Grille de saisie des notes D1 / D2 / Composition.
 *
 * URL : /admin/notes/saisie
 * Filtres sticky : Classe | Trimestre | Matière.
 * Lignes = élèves inscrits (photo, nom, matricule).
 */
class SaisieNotes extends Page
{
    protected string $view = 'filament.pages.saisie-notes';

    protected static ?string $slug = 'notes/saisie';

    protected static string | \UnitEnum | null $navigationGroup = 'Évaluations';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $title = 'Saisie des notes';

    protected static ?string $navigationLabel = 'Saisie des notes';

    protected static ?int $navigationSort = 2;

    public ?int $classeId = null;

    public ?int $periodeId = null;

    public ?int $matiereClasseId = null;

    /** @var list<array<string, mixed>> */
    public array $lignes = [];

    public function mount(): void
    {
        abort_unless(EcoleContext::get() !== null, 403, 'Aucune école active pour saisir des notes.');

        $classeId = (int) request()->query('classe_id', 0);

        if ($classeId > 0) {
            $annee = $this->anneeActive();

            $existe = $annee !== null
                && Classe::where('ecole_id', EcoleContext::get())
                    ->where('annee_scolaire_id', $annee->id)
                    ->whereKey($classeId)
                    ->exists();

            $this->classeId = $existe ? $classeId : null;
        }
    }

    public static function canAccess(): bool
    {
        return EcoleContext::get() !== null;
    }

    public function anneeActive(): ?AnneeScolaire
    {
        return AnneeScolaire::where('ecole_id', EcoleContext::get())
            ->where('est_active', true)
            ->first();
    }

    public function classes(): array
    {
        $annee = $this->anneeActive();

        if ($annee === null) {
            return [];
        }

        return Classe::where('ecole_id', EcoleContext::get())
            ->where('annee_scolaire_id', $annee->id)
            ->orderBy('nom_classe')
            ->pluck('nom_classe', 'id')
            ->all();
    }

    public function periodes(): array
    {
        $annee = $this->anneeActive();

        if ($annee === null) {
            return [];
        }

        return PeriodeScolaire::where('ecole_id', EcoleContext::get())
            ->where('annee_scolaire_id', $annee->id)
            ->orderBy('numero_ordre')
            ->pluck('libelle', 'id')
            ->all();
    }

    public function matieres(): array
    {
        $annee = $this->anneeActive();

        if ($annee === null || $this->classeId === null) {
            return [];
        }

        return MatiereClasse::where('ecole_id', EcoleContext::get())
            ->where('annee_scolaire_id', $annee->id)
            ->where('classe_id', $this->classeId)
            ->with('matiere')
            ->get()
            ->mapWithKeys(fn (MatiereClasse $mc): array => [
                $mc->id => sprintf('%s (coef %s)', $mc->matiere?->libelle_court ?? $mc->matiere_id, $mc->coefficient),
            ])
            ->all();
    }

    public function updatedClasseId(): void
    {
        $this->matiereClasseId = null;
        $this->lignes = [];
    }

    public function updatedPeriodeId(): void
    {
        $this->lignes = [];
    }

    public function updatedMatiereClasseId(): void
    {
        $this->chargerLignes();
    }

    /**
     * Marquage Dispensé : l'état des cellules est repoussé côté serveur pour
     * neutraliser valeurs et calcul de moyenne dès le basculement.
     */
    public function updatedLignes($name, $value): void
    {
        if (! str_contains($name, 'dispense')) {
            return;
        }

        $index = (int) explode('.', $name)[1] ?? null;

        if ($index === null || ! isset($this->lignes[$index])) {
            return;
        }

        if ((bool) $value) {
            $this->lignes[$index]['d1'] = null;
            $this->lignes[$index]['d2'] = null;
            $this->lignes[$index]['compo'] = null;
        }
    }

    protected function chargerLignes(): void
    {
        $this->lignes = [];

        $annee = $this->anneeActive();

        if ($annee === null || $this->classeId === null || $this->periodeId === null || $this->matiereClasseId === null) {
            return;
        }

        $this->lignes = app(NoteService::class)->lignes(
            $this->classeId,
            $this->periodeId,
            $this->matiereClasseId,
            $annee->id,
        );
    }

    public function enregistrer(): void
    {
        $annee = $this->anneeActive();

        if ($annee === null) {
            Notification::make()
                ->title('Aucune année scolaire active')
                ->danger()
                ->send();

            return;
        }

        if ($this->classeId === null || $this->periodeId === null || $this->matiereClasseId === null) {
            Notification::make()
                ->title('Sélection incomplète')
                ->body('Choisissez une classe, un trimestre et une matière avant d\'enregistrer.')
                ->warning()
                ->send();

            return;
        }

        if (count($this->lignes) === 0) {
            Notification::make()
                ->title('Aucun élève à enregistrer')
                ->body('La grille est vide : vérifiez les filtres sélectionnés.')
                ->warning()
                ->send();

            return;
        }

        $resultat = app(NoteService::class)->enregistrer(
            array_values($this->lignes),
            $this->classeId,
            $this->periodeId,
            $this->matiereClasseId,
            $annee->id,
            auth()->id(),
        );

        $this->chargerLignes();

        if (count($resultat['erreurs']) > 0) {
            Notification::make()
                ->title('Notes enregistrées avec erreurs')
                ->body($resultat['erreurs'][0])
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Notes enregistrées')
            ->body("{$resultat['ok']} élève(s) mis à jour.")
            ->success()
            ->send();
    }
}