<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\ImporteCsvFile;
use App\Filament\Resources\AbsenceResource;
use App\Imports\AbsencesImport;
use App\Models\AnneeScolaire;
use App\Services\EcoleContext;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Import CSV des absences (format : matricule_local;date;heures;justifiee;motif).
 */
class ImportAbsences extends Page implements HasForms
{
    use InteractsWithForms, ImporteCsvFile {
        ImporteCsvFile::form insteadof InteractsWithForms;
    }

    protected string $view = 'filament.pages.import-csv';

    protected static ?string $slug = 'imports/absences';

    protected static string | \UnitEnum | null $navigationGroup = 'Évaluations';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-minus';

    protected static ?string $title = 'Import CSV des absences';

    protected static ?string $navigationLabel = 'Import absences CSV';

    protected static ?int $navigationSort = 4;

    public function mount(): void
    {
        abort_unless(EcoleContext::get() !== null, 403, 'Aucune école active pour importer des absences.');

        $this->form->fill([]);
    }

    public static function canAccess(): bool
    {
        return EcoleContext::get() !== null;
    }

    protected function sousDossierImport(): string
    {
        return 'absences';
    }

    protected function typeImport(): string
    {
        return 'ABSENCES';
    }

    protected function formatImport(): string
    {
        return 'Format : matricule_local;date (JJ/MM/AAAA);heures;justifiee (OUI/NON);motif.';
    }

    protected function urlRetour(): string
    {
        return AbsenceResource::getUrl('index');
    }

    protected function importerFichier(string $cheminFichier): void
    {
        $anneeActive = AnneeScolaire::where('ecole_id', EcoleContext::get())
            ->where('est_active', true)
            ->firstOrFail();

        $import = new AbsencesImport(EcoleContext::get(), $anneeActive->id);
        Excel::import($import, $cheminFichier);

        $this->lignesOk = $import->getLignesOk();
        $this->lignesKo = $import->getLignesKo();
        $this->erreurs = $import->getErreurs();
    }
}