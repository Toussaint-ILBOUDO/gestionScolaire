<?php

namespace Tests\Feature;

use App\Filament\Pages\ImportNotes;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Evaluation;
use App\Models\Import;
use App\Models\Note;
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

class NotesImportCsvTest extends TestCase
{
    use RefreshDatabase;

    private int $matriculeAwa;

    private int $matriculeIssa;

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

        $eleveService = app(EleveService::class);
        $inscriptionService = app(InscriptionService::class);

        $awa = $eleveService->creer(['nom' => 'OUEDRAOGO', 'prenom' => 'Awa', 'date_naissance' => '2012-01-15', 'lieu_naissance' => 'Ouaga', 'sexe' => 'F', 'nationalite' => 'Burkinabè'], $ecole->id);
        $inscriptionAwa = $inscriptionService->inscrire($awa, $classe->id, $annee->id, $ecole->id);

        $issa = $eleveService->creer(['nom' => 'COMPAORE', 'prenom' => 'Issa', 'date_naissance' => '2011-04-22', 'lieu_naissance' => 'Koudougou', 'sexe' => 'M', 'nationalite' => 'Burkinabè'], $ecole->id);
        $inscriptionIssa = $inscriptionService->inscrire($issa, $classe->id, $annee->id, $ecole->id);

        $this->matriculeAwa = $inscriptionAwa->numero_matricule_local;
        $this->matriculeIssa = $inscriptionIssa->numero_matricule_local;
    }

    public function test_import_notes_cree_evaluations_et_notes(): void
    {
        $csv = "matricule_local;matiere;trimestre;D1;D2;compo\n"
            . "{$this->matriculeAwa};MATH;1;12,5;13;14,75\n"
            . "{$this->matriculeIssa};Mathématiques;T1;9;10,25;11\n";

        $component = Livewire::test(ImportNotes::class)
            ->assertOk()
            ->set('data.fichier', UploadedFile::fake()->createWithContent('notes.csv', $csv))
            ->call('importer');

        $this->assertSame(3, Evaluation::count());
        $this->assertSame(
            ['DEVOIR_1', 'DEVOIR_2', 'COMPOSITION'],
            Evaluation::orderBy('id')->pluck('type_evaluation')->all(),
        );

        $this->assertSame(6, Note::count());
        $this->assertSame(6, Note::where('statut_presence', 'PRESENT')->count());

        $import = Import::where('type', 'NOTES')->firstOrFail();
        $this->assertSame('TERMINE', $import->statut);
        $this->assertSame(2, $import->lignes_ok);
        $this->assertSame(0, $import->lignes_ko);

        $this->assertTrue((bool) $component->get('resultatMessage'));

        $this->assertCount(0, Storage::disk('public')->files('imports/notes'), 'Le fichier importé doit être supprimé.');
    }

    public function test_matricule_inconnu_marque_la_ligne_en_erreur(): void
    {
        $csv = "matricule_local;matiere;trimestre;D1;D2;compo\n"
            . "{$this->matriculeAwa};MATH;1;12,5;13;14,75\n"
            . "99999999;MATH;1;9;10;11\n";

        Livewire::test(ImportNotes::class)
            ->assertOk()
            ->set('data.fichier', UploadedFile::fake()->createWithContent('notes_bad.csv', $csv))
            ->call('importer');

        $import = Import::where('type', 'NOTES')->firstOrFail();
        $this->assertSame('ANOMALIE', $import->statut);
        $this->assertSame(1, $import->lignes_ok);
        $this->assertSame(1, $import->lignes_ko);
        $this->assertStringContainsString('introuvable', $import->message_erreur);
    }
}