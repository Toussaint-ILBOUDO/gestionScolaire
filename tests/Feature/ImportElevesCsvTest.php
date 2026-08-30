<?php

namespace Tests\Feature;

use App\Imports\EleveImport;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Inscription;
use App\Models\User;
use App\Services\EcoleContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ImportElevesCsvTest extends TestCase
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

    public function test_import_csv_separes_par_point_virgule(): void
    {
        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $annee = AnneeScolaire::where('ecole_id', $admin->ecole_id)->first();
        $classe = Classe::where('ecole_id', $admin->ecole_id)->where('nom_classe', '6ème A')->first();

        $csv = "nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse\n"
            . "OUEDRAOGO;Awa;15/01/2012;Ouaga;F;Burkinabè;6ème A;Alima OUEDRAOGO;70123456;alima@mail.com;MERE;Secteur 1\n"
            . "ZONGO;Pascaline;2011-05-03;Kadiogo;F;Burkinabè;Classe Inexistante;;;;;\n"
            . "COMPAORE;Bernadette;31/04/2020;Kadiogo;F;Burkinabè;6ème A;;;;;\n";

        $fichier = base_path('storage/app/tests_import_eleves.csv');
        file_put_contents($fichier, $csv);

        $import = new EleveImport($admin->ecole_id, $annee->id);
        Excel::import($import, $fichier);

        $this->assertSame(1, $import->getLignesOk(), 'Une ligne valide doit être importée.');
        $this->assertSame(2, $import->getLignesKo(), 'La classe inconnue et la date impossible doivent être rejetées.');
        $this->assertStringContainsString('Classe Inexistante', $import->getErreurs()[0] ?? '');
        $this->assertStringContainsString('Date invalide', $import->getErreurs()[1] ?? '');
        $this->assertStringContainsString('Ligne 4', $import->getErreurs()[1] ?? '');

        $eleve = Eleve::where('nom', 'OUEDRAOGO')->where('prenom', 'Awa')->first();
        $this->assertNotNull($eleve);
        $this->assertEquals($admin->ecole_id, $eleve->ecole_id, 'L\'élève importé doit appartenir à l\'école de l\'admin.');

        $contact = $eleve->personnesAContacter->first();
        $this->assertNotNull($contact);
        $this->assertSame('70123456', $contact->telephone_principal);
        $this->assertSame($admin->ecole_id, $contact->ecole_id);

        $inscription = Inscription::where('eleve_id', $eleve->id)->first();
        $this->assertNotNull($inscription);
        $this->assertEquals($admin->ecole_id, $inscription->ecole_id);
        $this->assertEquals($classe->id, $inscription->classe_id);
        $this->assertNotNull($inscription->numero_matricule_local);
    }
}