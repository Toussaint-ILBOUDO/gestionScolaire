<?php

namespace Tests\Feature;

use App\Filament\Resources\EleveResource\Pages\ImportEleves;
use App\Models\Inscription;
use App\Models\Import;
use App\Models\User;
use App\Services\EcoleContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ImportUploadReelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        EcoleContext::clear();
        $this->seed();
        EcoleContext::clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }

    public function test_un_upload_reel_est_importe_sur_le_disque_du_champ(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);

        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $csv = "nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse\n"
            . "OUEDRAOGO;Awa;15/01/2012;Ouaga;F;Burkinabè;6ème A;Alima OUEDRAOGO;70123456;alima@mail.com;MERE;Secteur 1\n"
            . "COMPAORE;Issa;22/04/2011;Koudougou;M;Burkinabè;6ème B;S. COMPAORE;76012345;;PERE;Secteur 2\n";

        $component = Livewire::test(ImportEleves::class)
            ->assertOk()
            ->set('data.fichier', UploadedFile::fake()->createWithContent('eleves.csv', $csv))
            ->call('importer');

        $this->assertSame(2, \App\Models\Eleve::count());
        $this->assertSame(2, Inscription::count());

        $import = Import::firstOrFail();
        $this->assertSame('ELEVES', $import->type);
        $this->assertSame('TERMINE', $import->statut);
        $this->assertSame(2, $import->lignes_ok);
        $this->assertSame(0, $import->lignes_ko);

        $this->assertSame(['COMPAORE', 'OUEDRAOGO'], \App\Models\Eleve::pluck('nom')->sort()->values()->all());

        $this->assertCount(0, Storage::disk('public')->files('imports/eleves'), 'Le fichier importé doit être supprimé.');

        $eleve = \App\Models\Eleve::where('nom', 'OUEDRAOGO')->firstOrFail();
        $this->assertSame('Awa', $eleve->prenom);
        $this->assertTrue((bool) $component->get('resultatMessage'));
    }
}