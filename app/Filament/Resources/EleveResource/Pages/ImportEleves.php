<?php

namespace App\Filament\Resources\EleveResource\Pages;

use App\Filament\Resources\EleveResource;
use App\Imports\EleveImport;
use App\Models\AnneeScolaire;
use App\Models\Import;
use App\Services\EcoleContext;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Maatwebsite\Excel\Facades\Excel;

class ImportEleves extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.resources.eleve-resource.pages.import-eleves';

    protected static string $resource = EleveResource::class;

    protected static ?string $title = 'Import CSV des élèves';

    public ?array $data = [];

    public ?string $resultatMessage = null;

    public int $lignesOk = 0;

    public int $lignesKo = 0;

    public array $erreurs = [];

    public function mount(): void
    {
        abort_unless(EcoleContext::get() !== null, 403, 'Aucune école active pour importer des élèves.');

        $this->form->fill([]);
    }

    public function form(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema
            ->statePath('data')
            ->schema([
            \Filament\Schemas\Components\Section::make('Import CSV')
                ->description('Format : nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse')
                ->schema([
                    Forms\Components\FileUpload::make('fichier')
                        ->label('Fichier CSV')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv'])
                        ->maxSize(10240)
                        ->required()
                        ->disk('public')
                        ->directory('imports/eleves'),
                ]),
            \Filament\Schemas\Components\Section::make('Paramètres')
                ->schema([
                    Forms\Components\Toggle::make('remplacer_existants')
                        ->label('Remplacer les élèves existants (même nom + prénom)')
                        ->default(false),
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

        if (!$anneeActive) {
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

        // Filament v5 ne matérialise le fichier sur le disque qu'à la
        // déshydratation de l'état Livewire (fin de la requête). Si l'utilisateur
        // clique sur « Importer » avant ce cycle, l'état contient encore un objet
        // `TemporaryUploadedFile` : on le range immédiatement sur le bon disque.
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

        if (!file_exists($cheminFichier)) {
            $this->form->fill([]);
            Notification::make()
                ->title('Fichier déjà importé')
                ->body('Ce fichier a déjà été traité. Sélectionnez un nouveau fichier CSV.')
                ->info()
                ->send();
            return;
        }

        try {
            $import = new EleveImport($ecoleId, $anneeActive->id);
            Excel::import($import, $cheminFichier);

            $this->lignesOk = $import->getLignesOk();
            $this->lignesKo = $import->getLignesKo();
            $this->erreurs = $import->getErreurs();
            $this->resultatMessage = true;

            Import::create([
                'ecole_id' => $ecoleId,
                'type' => 'ELEVES',
                'nom_fichier' => $nomOriginal,
                'statut' => $this->lignesKo > 0 ? 'ANOMALIE' : 'TERMINE',
                'total_lignes' => $this->lignesOk + $this->lignesKo,
                'lignes_ok' => $this->lignesOk,
                'lignes_ko' => $this->lignesKo,
                'message_erreur' => !empty($this->erreurs) ? implode("\n", $this->erreurs) : null,
                'importe_par_user_id' => auth()->id(),
            ]);

            $titre = $this->lignesKo > 0 ? 'Import terminé avec erreurs' : 'Import réussi';

            Notification::make()
                ->title($titre)
                ->body("{$this->lignesOk} élèves importés, {$this->lignesKo} erreurs.")
                ->success()
                ->send();

        } catch (\Throwable $e) {
            Log::error('Import élèves : échec inattendu', [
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