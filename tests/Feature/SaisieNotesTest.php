<?php

namespace Tests\Feature;

use App\Filament\Pages\SaisieNotes;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\MatiereClasse;
use App\Models\Note;
use App\Models\PeriodeScolaire;
use App\Models\User;
use App\Services\EcoleContext;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SaisieNotesTest extends TestCase
{
    use RefreshDatabase;

    private array $refs;

    protected function setUp(): void
    {
        parent::setUp();

        EcoleContext::clear();
        $this->seed();
        EcoleContext::clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);
        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $ecole = Ecole::where('code_ecole', 'EIJ')->firstOrFail();
        $annee = AnneeScolaire::where('ecole_id', $ecole->id)->where('est_active', true)->firstOrFail();
        $classe = Classe::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('nom_classe', '6ème A')->firstOrFail();
        $periode = PeriodeScolaire::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('numero_ordre', 1)->firstOrFail();
        $matiereClasse = MatiereClasse::where('ecole_id', $ecole->id)
            ->where('classe_id', $classe->id)
            ->whereHas('matiere', fn ($q) => $q->where('code_matiere', 'MATH'))
            ->firstOrFail();

        $this->refs = compact('ecole', 'annee', 'classe', 'periode', 'matiereClasse');

        $this->inscrireEleve('OUEDRAOGO', 'Awa');
        $this->inscrireEleve('COMPAORE', 'Issa');
    }

    private function inscrireEleve(string $nom, string $prenom): Eleve
    {
        $eleve = app(EleveService::class)->creer([
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => '2012-01-15',
            'lieu_naissance' => 'Ouagadougou',
            'sexe' => 'M',
            'nationalite' => 'Burkinabè',
        ], $this->refs['ecole']->id);

        app(InscriptionService::class)->inscrire(
            $eleve,
            $this->refs['classe']->id,
            $this->refs['annee']->id,
            $this->refs['ecole']->id,
        );

        return $eleve;
    }

    public function test_aucune_evaluation_nexiste_puis_est_creee_avec_les_notes(): void
    {
        $this->assertSame(0, Evaluation::count());

        $component = Livewire::test(SaisieNotes::class)
            ->set('classeId', $this->refs['classe']->id)
            ->set('periodeId', $this->refs['periode']->id)
            ->set('matiereClasseId', $this->refs['matiereClasse']->id)
            ->assertSet('matiereClasseId', $this->refs['matiereClasse']->id);

        $this->assertCount(2, $component->get('lignes'));

        $component
            ->set('lignes.0.d1', '12,5')
            ->set('lignes.0.d2', '13')
            ->set('lignes.0.compo', '14,75')
            ->set('lignes.1.d1', '9')
            ->set('lignes.1.d2', '10,25')
            ->set('lignes.1.compo', '11')
            ->call('enregistrer');

        $this->assertSame(3, Evaluation::count());

        $types = Evaluation::orderBy('id')->pluck('type_evaluation')->all();
        $this->assertSame(['DEVOIR_1', 'DEVOIR_2', 'COMPOSITION'], $types);

        $this->assertSame(6, Note::count());
        $this->assertSame(6, Note::where('statut_presence', 'PRESENT')->count());

        $compo = Note::whereHas('evaluation', fn ($q) => $q->where('type_evaluation', 'COMPOSITION'))
            ->whereHas('inscription', fn ($q) => $q->whereHas('eleve', fn ($e) => $e->where('nom', 'OUEDRAOGO')))
            ->firstOrFail();
        $this->assertSame('14.750', $compo->valeur_note);

        $lignes = $component->get('lignes');
        $this->assertSame('14.75', $lignes[0]['compo']);
        $this->assertFalse((bool) $lignes[0]['dispense']);
    }

    public function test_un_eleve_dispense_est_exclu_du_calcul(): void
    {
        Livewire::test(SaisieNotes::class)
            ->set('classeId', $this->refs['classe']->id)
            ->set('periodeId', $this->refs['periode']->id)
            ->set('matiereClasseId', $this->refs['matiereClasse']->id)
            ->set('lignes.0.d1', '12')
            ->set('lignes.0.d2', '13')
            ->set('lignes.1.dispense', true)
            ->call('enregistrer');

        $this->assertSame(2, Note::where('statut_presence', 'PRESENT')->count());

        $dispenses = Note::where('statut_presence', 'DISPENSE')->get();
        $this->assertCount(3, $dispenses);
        $this->assertTrue($dispenses->every(fn (Note $n) => $n->valeur_note === null));
    }

    public function test_une_note_hors_bornes_bloque_la_ligne(): void
    {
        $resultat = app(\App\Services\NoteService::class)->enregistrer(
            [
                [
                    'inscription_id' => (int) \App\Models\Inscription::first()->id,
                    'nom' => 'OUEDRAOGO',
                    'prenom' => 'Awa',
                    'matricule' => 'TEST0001',
                    'd1' => '25',
                    'd2' => '10',
                    'compo' => '10',
                    'dispense' => false,
                ],
            ],
            $this->refs['classe']->id,
            $this->refs['periode']->id,
            $this->refs['matiereClasse']->id,
            $this->refs['annee']->id,
        );

        $this->assertSame(0, $resultat['ok']);
        $this->assertCount(1, $resultat['erreurs']);
        $this->assertStringContainsString('hors 0-20', $resultat['erreurs'][0]);
        $this->assertSame(0, Note::count());
    }

    public function test_le_pas_de_025_est_verifie(): void
    {
        $inscriptionId = (int) \App\Models\Inscription::first()->id;

        $resultat = app(\App\Services\NoteService::class)->enregistrer(
            [
                [
                    'inscription_id' => $inscriptionId,
                    'nom' => 'OUEDRAOGO',
                    'prenom' => 'Awa',
                    'matricule' => 'TEST0001',
                    'd1' => '12,3',
                    'd2' => '10',
                    'compo' => '',
                    'dispense' => false,
                ],
            ],
            $this->refs['classe']->id,
            $this->refs['periode']->id,
            $this->refs['matiereClasse']->id,
            $this->refs['annee']->id,
        );

        $this->assertSame(0, $resultat['ok']);
        $this->assertStringContainsString('pas', $resultat['erreurs'][0]);
    }

    public function test_une_cellule_vide_efface_la_note_existante(): void
    {
        $inscriptionId = (int) \App\Models\Inscription::first()->id;

        $service = app(\App\Services\NoteService::class);

        $service->enregistrer(
            [[
                'inscription_id' => $inscriptionId,
                'nom' => 'OUEDRAOGO',
                'prenom' => 'Awa',
                'matricule' => 'TEST0001',
                'd1' => '12',
                'd2' => '13',
                'compo' => '14',
                'dispense' => false,
            ]],
            $this->refs['classe']->id,
            $this->refs['periode']->id,
            $this->refs['matiereClasse']->id,
            $this->refs['annee']->id,
        );

        $this->assertSame(3, Note::count());

        // On vide la composition : sa note disparaît, D1/D2 restent.
        $service->enregistrer(
            [[
                'inscription_id' => $inscriptionId,
                'nom' => 'OUEDRAOGO',
                'prenom' => 'Awa',
                'matricule' => 'TEST0001',
                'd1' => '12',
                'd2' => '13',
                'compo' => '',
                'dispense' => false,
            ]],
            $this->refs['classe']->id,
            $this->refs['periode']->id,
            $this->refs['matiereClasse']->id,
            $this->refs['annee']->id,
        );

        $this->assertSame(2, Note::count());
        $this->assertSame(0, Note::whereHas('evaluation', fn ($q) => $q->where('type_evaluation', 'COMPOSITION'))->count());
    }
}