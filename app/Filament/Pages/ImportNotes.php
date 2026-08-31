<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ImporteCsvFile;
use App\Imports\NotesImport;
use App\Models\AnneeScolaire;
use App\Services\EcoleContext;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Import CSV des notes (format : matricule_local;matiere;trimestre;D1;D2;compo).
 */
class ImportNotes extends Page implements HasForms
{
    use InteractsWithForms, ImporteCsvFile {
        ImporteCsvFile::form insteadof InteractsWithForms;
    }

    protected string $view = 'filament.pages.import-csv';

    protected static ?string $slug = 'imports/notes';

    protected static string | \UnitEnum | null $navigationGroup = 'Évaluations';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static ?string $title = 'Import CSV des notes';

    protected static ?string $navigationLabel = 'Import notes CSV';

    protected static ?int $navigationSort = 3;

    public function mount(): void
    {
        abort_unless(EcoleContext::get() !== null, 403, 'Aucune école active pour importer des notes.');

        $this->form->fill([]);
    }

    public static function canAccess(): bool
    {
        return EcoleContext::get() !== null;
    }

    protected function sousDossierImport(): string
    {
        return 'notes';
    }

    protected function typeImport(): string
    {
        return 'NOTES';
    }

    protected function formatImport(): string
    {
        return 'Format : matricule_local;matiere;trimestre;D1;D2;compo — matière par code ou libellé court, trimestre par 1/2/3 ou libellé.';
    }

    protected function urlRetour(): string
    {
        return SaisieNotes::getUrl();
    }

    protected function importerFichier(string $cheminFichier): void
    {
        $anneeActive = AnneeScolaire::where('ecole_id', EcoleContext::get())
            ->where('est_active', true)
            ->firstOrFail();

        $import = new NotesImport(EcoleContext::get(), $anneeActive->id);
        Excel::import($import, $cheminFichier);

        $this->lignesOk = $import->getLignesOk();
        $this->lignesKo = $import->getLignesKo();
        $this->erreurs = $import->getErreurs();
    }
}