<?php

namespace Tests\Feature;

use App\Filament\Resources\EleveResource\Pages\ImportEleves;
use App\Models\User;
use App\Services\EcoleContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Models\Import;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ImportElevesPageTest extends TestCase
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

    private function monturePage(string $fichier, string $contenu): \Livewire\Features\SupportTesting\Testable
    {
        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);

        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Storage::disk('public')->put($fichier, $contenu);

        return Livewire::test(ImportEleves::class)
            ->assertOk()
            ->set('data.fichier', [$fichier]);
    }

    public function test_le_upload_de_fichier_est_lie_a_la_propriete_data(): void
    {
        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);

        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Régression : le champ FileUpload 'fichier' doit vivre sous $data
        // (statePath 'data'), sinon la finalisation d'upload Livewire lève
        // PropertyNotFoundException sur la propriété $fichier.
        $component = Livewire::test(ImportEleves::class)->assertOk();

        $schema = $component->instance()->getSchema('form');

        $chemins = collect($schema->getFlatFields())
            ->map(fn ($champ) => $champ->getStatePath())
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['data.fichier', 'data.remplacer_existants'], $chemins);
    }

    public function test_importer_reinitialise_le_champ_et_accepte_un_nouveau_fichier(): void
    {
        $csv = "nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse\n"
            . "OUEDRAOGO;Awa;15/01/2012;Ouaga;F;Burkinabè;6ème A;Alima OUEDRAOGO;70123456;alima@mail.com;MERE;Secteur 1\n";

        // Premier import : tout se passe bien.
        $composant = $this->monturePage('imports/eleves/premier.csv', $csv);
        $composant->call('importer');

        $this->assertSame(1, $composant->get('lignesOk'));
        $this->assertTrue((bool) $composant->get('resultatMessage'));
        $this->assertEmpty($composant->get('data.fichier'), 'Le champ fichier doit être réinitialisé après l\'import.');
        $this->assertFalse(Storage::disk('public')->exists('imports/eleves/premier.csv'), 'Le fichier consommé doit être supprimé.');
        $this->assertSame(1, Import::count());
        $this->assertSame('TERMINE', Import::first()->statut);

        // Second import : un nouveau fichier fonctionne normalement.
        $composant->set('data.fichier', ['imports/eleves/second.csv']);
        Storage::disk('public')->put('imports/eleves/second.csv', $csv);
        $composant->call('importer');

        $this->assertSame(1, $composant->get('lignesOk'), 'Le compteur affiche le résultat du dernier import.');
        $this->assertSame(2, Import::count(), 'Un deuxième import doit être enregistré.');
        $this->assertSame(2, Import::count());
    }

    public function test_recliquer_sans_nouveau_fichier_ne_leve_pas_fichier_introuvable(): void
    {
        $csv = "nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse\n"
            . "OUEDRAOGO;Awa;15/01/2012;Ouaga;F;Burkinabè;6ème A;Alima OUEDRAOGO;70123456;alima@mail.com;MERE;Secteur 1\n";

        $fichier = 'imports/eleves/pj.csv';
        $composant = $this->monturePage($fichier, $csv);
        $composant->call('importer');
        $this->assertSame(1, $composant->get('lignesOk'));

        // Le champ a été réinitialisé : re-cliquer renvoie le message
        // « Veuillez sélectionner un fichier CSV », sans exception ni KO.
        $composant->call('importer');
        $this->assertSame(1, $composant->get('lignesOk'));
        $this->assertSame(0, $composant->get('lignesKo'));
        $this->assertSame(1, Import::count());
    }
}