<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Configuration;
use App\Models\Ecole;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\MatiereClasse;
use App\Models\Note;
use App\Models\PeriodeScolaire;
use App\Models\User;
use App\Services\EcoleContext;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Garde-fou : les modèles S5/S6 doivent rester alignés sur les migrations.
 * (colonnes valeur_note / statut_presence / type_evaluation / note_maximale /
 * nombre_heures / est_justifiee / type_valeur…).
 */
class NotesModelsAlignedTest extends TestCase
{
    use RefreshDatabase;

    private int $ecoleId;

    private int $anneeId;

    private int $classeId;

    private int $periodeId;

    private int $matiereClasseId;

    private int $inscriptionId;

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

        $ecole = Ecole::where('code_ecole', 'EIJ')->firstOrFail();
        $annee = AnneeScolaire::where('ecole_id', $ecole->id)->where('est_active', true)->firstOrFail();
        $classe = Classe::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('nom_classe', '6ème A')->firstOrFail();
        $periode = PeriodeScolaire::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('numero_ordre', 1)->firstOrFail();
        $matiereClasse = MatiereClasse::where('ecole_id', $ecole->id)
            ->where('classe_id', $classe->id)
            ->whereHas('matiere', fn ($q) => $q->where('code_matiere', 'MATH'))
            ->firstOrFail();

        $eleve = app(EleveService::class)->creer(['nom' => 'SAWADOGO', 'prenom' => 'Moussa', 'date_naissance' => '2012-06-01', 'lieu_naissance' => 'Bobo', 'sexe' => 'M', 'nationalite' => 'Burkinabè'], $ecole->id);
        $inscription = app(InscriptionService::class)->inscrire($eleve, $classe->id, $annee->id, $ecole->id);

        $this->ecoleId = $ecole->id;
        $this->anneeId = $annee->id;
        $this->classeId = $classe->id;
        $this->periodeId = $periode->id;
        $this->matiereClasseId = $matiereClasse->id;
        $this->inscriptionId = $inscription->id;
    }

    public function test_evaluation_et_note_utilisent_les_bonnes_colonnes(): void
    {
        $evaluation = Evaluation::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'periode_scolaire_id' => $this->periodeId,
            'classe_id' => $this->classeId,
            'matiere_classe_id' => $this->matiereClasseId,
            'type_evaluation' => 'DEVOIR_1',
            'titre' => 'Devoir 1',
            'note_maximale' => 20,
            'date_evaluation' => '2025-10-01',
            'statut_evaluation' => 'OUVERTE',
            'cree_par_user_id' => auth()->id(),
        ]);

        Note::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'classe_id' => $this->classeId,
            'evaluation_id' => $evaluation->id,
            'inscription_id' => $this->inscriptionId,
            'valeur_note' => 14.5,
            'statut_presence' => 'PRESENT',
            'saisi_par_user_id' => auth()->id(),
        ]);

        $note = Note::firstOrFail();
        $this->assertSame('PRESENT', $note->statut_presence);
        $this->assertSame('14.500', $note->valeur_note);
        $this->assertSame($evaluation->id, $note->evaluation_id);

        $note->update(['statut_presence' => 'DISPENSE', 'valeur_note' => null]);
        $this->assertSame('DISPENSE', $note->fresh()->statut_presence);
        $this->assertNull($note->fresh()->valeur_note);
    }

    public function test_absence_et_configuration_utilisent_les_bonnes_colonnes(): void
    {
        $absence = Absence::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'periode_scolaire_id' => $this->periodeId,
            'inscription_id' => $this->inscriptionId,
            'date_absence' => '2025-10-15',
            'est_justifiee' => false,
            'motif' => 'Retard',
            'nombre_heures' => 2.5,
        ]);

        $this->assertSame('2.50', $absence->fresh()->nombre_heures);
        $this->assertFalse((bool) $absence->fresh()->est_justifiee);
        $this->assertSame('Retard', $absence->fresh()->motif);

        Configuration::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => null,
            'cle' => 'coef_devoir',
            'valeur' => '0,40',
            'type_valeur' => 'FLOAT',
        ]);

        Configuration::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'cle' => 'valeur_point_absence',
            'valeur' => '0,05',
            'type_valeur' => 'FLOAT',
        ]);

        $this->assertSame(2, Configuration::count());
        $this->assertSame('FLOAT', Configuration::where('cle', 'coef_devoir')->firstOrFail()->type_valeur);
    }
}