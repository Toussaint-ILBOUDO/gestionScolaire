<?php

namespace Tests\Feature;

use App\Filament\Pages\ImportAbsences;
use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Import;
use App\Models\PeriodeScolaire;
use App\Models\User;
use App\Services\EcoleContext;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AbsencesImportCsvTest extends TestCase
{
    use RefreshDatabase;

    private int $matriculeAwa;

    private int $matriculeIssa;

    private int $anneeId;

    private int $ecoleId;

    protected function setUp(): void
    {
        parent::setUp();

        EcoleContext::clear();
        $this->seed();
        EcoleContext::clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        Storage::fake('public');

        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);
        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $ecole = Ecole::where('code_ecole', 'EIJ')->firstOrFail();
        $annee = AnneeScolaire::where('ecole_id', $ecole->id)->where('est_active', true)->firstOrFail();
        $classe = Classe::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('nom_classe', '6ème A')->firstOrFail();

        $this->ecoleId = $ecole->id;
        $this->anneeId = $annee->id;

        $eleveService = app(EleveService::class);
        $inscriptionService = app(InscriptionService::class);

        $awa = $eleveService->creer(['nom' => 'OUEDRAOGO', 'prenom' => 'Awa', 'date_naissance' => '2012-01-15', 'lieu_naissance' => 'Ouaga', 'sexe' => 'F', 'nationalite' => 'Burkinabè'], $ecole->id);
        $inscriptionAwa = $inscriptionService->inscrire($awa, $classe->id, $annee->id, $ecole->id);

        $issa = $eleveService->creer(['nom' => 'COMPAORE', 'prenom' => 'Issa', 'date_naissance' => '2011-04-22', 'lieu_naissance' => 'Koudougou', 'sexe' => 'M', 'nationalite' => 'Burkinabè'], $ecole->id);
        $inscriptionIssa = $inscriptionService->inscrire($issa, $classe->id, $annee->id, $ecole->id);

        $this->matriculeAwa = $inscriptionAwa->numero_matricule_local;
        $this->matriculeIssa = $inscriptionIssa->numero_matricule_local;
    }

    public function test_import_absences_repartit_dans_la_periode(): void
    {
        $csv = "matricule_local;date;heures;justifiee;motif\n"
            . "{$this->matriculeAwa};15/10/2025;2,5;NON;Retard\n"
            . "{$this->matriculeIssa};20/11/2025;1;OUI;Maladie\n";

        $component = Livewire::test(ImportAbsences::class)
            ->assertOk()
            ->set('data.fichier', UploadedFile::fake()->createWithContent('absences.csv', $csv))
            ->call('importer');

        $this->assertSame(2, Absence::count());

        $absenceAwa = Absence::whereHas('inscription', fn ($q) => $q->where('numero_matricule_local', $this->matriculeAwa))->firstOrFail();
        $this->assertSame('2.50', $absenceAwa->nombre_heures);
        $this->assertFalse((bool) $absenceAwa->est_justifiee);
        $this->assertSame('2025-10-15', $absenceAwa->date_absence->toDateString());
        $this->assertSame('Retard', $absenceAwa->motif);

        $periode = PeriodeScolaire::findOrFail($absenceAwa->periode_scolaire_id);
        $this->assertSame(1, $periode->numero_ordre, 'L\'absence d\'octobre doit tomber au 1er trimestre.');

        $import = Import::where('type', 'ABSENCES')->firstOrFail();
        $this->assertSame('TERMINE', $import->statut);
        $this->assertSame(2, $import->lignes_ok);
        $this->assertTrue((bool) $component->get('resultatMessage'));

        $this->assertCount(0, Storage::disk('public')->files('imports/absences'), 'Le fichier importé doit être supprimé.');
    }

    public function test_date_hors_periode_ou_justifiee_invalide_est_rejetee(): void
    {
        $csv = "matricule_local;date;heures;justifiee;motif\n"
            . "{$this->matriculeAwa};15/10/2025;2;NON;Retard\n"
            . "{$this->matriculeIssa};31/07/2025;1;NON;Hors annee\n"
            . "{$this->matriculeAwa};16/10/2025;2;PEUT-ETRE;Vacances\n";

        Livewire::test(ImportAbsences::class)
            ->assertOk()
            ->set('data.fichier', UploadedFile::fake()->createWithContent('absences_bad.csv', $csv))
            ->call('importer');

        $this->assertSame(1, Absence::count());

        $import = Import::where('type', 'ABSENCES')->firstOrFail();
        $this->assertSame('ANOMALIE', $import->statut);
        $this->assertSame(1, $import->lignes_ok);
        $this->assertSame(2, $import->lignes_ko);
        $this->assertStringContainsString('période scolaire', $import->message_erreur);
        $this->assertStringContainsString('OUI ou NON', $import->message_erreur);
    }
}