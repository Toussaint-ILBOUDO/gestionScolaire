<?php

namespace App\Filament\Pages\Concerns;

use App\Models\AnneeScolaire;
use App\Models\Import;
use App\Services\EcoleContext;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Logique commune des pages d'import CSV (notes, absences) :
 * upload sur disque public, exécution de l'importer, rapport d'erreurs,
 * traçabilité dans la table `imports`, nettoyage du fichier.
 */
trait ImporteCsvFile
{
    public ?array $data = [];

    public ?string $resultatMessage = null;

    public int $lignesOk = 0;

    public int $lignesKo = 0;

    public array $erreurs = [];

    abstract protected function sousDossierImport(): string;

    abstract protected function typeImport(): string;

    abstract protected function formatImport(): string;

    abstract protected function urlRetour(): string;

    /**
     * Exécute l'importer sur le chemin absolu du fichier CSV.
     */
    abstract protected function importerFichier(string $cheminFichier): void;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->schema([
                \Filament\Schemas\Components\Section::make('Import CSV')
                    ->description(fn () => $this->formatImport())
                    ->schema([
                        Forms\Components\FileUpload::make('fichier')
                            ->label('Fichier CSV')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                            ->maxSize(10240)
                            ->required()
                            ->disk('public')
                            ->directory('imports/' . $this->sousDossierImport()),
                    ]),
            ]);
    }

    public function importer(): void
    {
        $data = $this->form->getState();

        if (empty($data['fichier'])) {
            Notification::make()
                ->title('Veuillez sélectionner un fichier CSV')
                ->warning()
                ->send();

            return;
        }

        $ecoleId = EcoleContext::get();
        $anneeActive = AnneeScolaire::where('ecole_id', $ecoleId)
            ->where('est_active', true)
            ->first();

        if ($anneeActive === null) {
            Notification::make()
                ->title('Aucune année scolaire active')
                ->body('Créez et activez une année scolaire avant d\'importer.')
                ->danger()
                ->send();

            return;
        }

        // Le disque d'écriture du fichier est celui configuré sur le champ
        // FileUpload (« public »). Le chemin stocké est relatif à ce disque.
        $champFichier = collect($this->form->getFlatFields(withAbsoluteKeys: true))
            ->first(fn ($c) => $c->getName() === 'data.fichier');
        $disque = $champFichier?->getDiskName() ?? 'public';
        $stockage = Storage::disk($disque);

        $fichier = $data['fichier'];
        $nomOriginal = $fichier instanceof TemporaryUploadedFile
            ? $fichier->getClientOriginalName()
            : basename($fichier);

        if ($fichier instanceof TemporaryUploadedFile) {
            $cheminStocke = $champFichier?->saveUploadedFile($fichier);

            if (blank($cheminStocke)) {
                $fichier->delete();
                $this->form->fill([]);
                Notification::make()
                    ->title('Fichier introuvable')
                    ->body('Sélectionnez un nouveau fichier CSV.')
                    ->danger()
                    ->send();

                return;
            }

            $fichier->delete();
            $data['fichier'] = $cheminStocke;
        }

        $cheminFichier = $stockage->path($data['fichier']);

        if (! file_exists($cheminFichier)) {
            $this->form->fill([]);
            Notification::make()
                ->title('Fichier déjà importé')
                ->body('Ce fichier a déjà été traité. Sélectionnez un nouveau fichier CSV.')
                ->info()
                ->send();

            return;
        }

        try {
            $this->importerFichier($cheminFichier);

            $this->resultatMessage = true;

            Import::create([
                'ecole_id' => $ecoleId,
                'type' => $this->typeImport(),
                'nom_fichier' => $nomOriginal,
                'statut' => $this->lignesKo > 0 ? 'ANOMALIE' : 'TERMINE',
                'total_lignes' => $this->lignesOk + $this->lignesKo,
                'lignes_ok' => $this->lignesOk,
                'lignes_ko' => $this->lignesKo,
                'message_erreur' => ! empty($this->erreurs) ? implode("\n", $this->erreurs) : null,
                'importe_par_user_id' => auth()->id(),
            ]);

            Notification::make()
                ->title($this->lignesKo > 0 ? 'Import terminé avec erreurs' : 'Import réussi')
                ->body("{$this->lignesOk} ligne(s) importée(s), {$this->lignesKo} erreur(s).")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Log::error('Import CSV ' . $this->typeImport() . ' : échec inattendu', [
                'message' => $e->getMessage(),
                'fichier' => $data['fichier'] ?? null,
            ]);
            Notification::make()
                ->title('Erreur lors de l\'import')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            $stockage->delete($data['fichier'] ?? null);
            $this->form->fill([]);
        }
    }
}