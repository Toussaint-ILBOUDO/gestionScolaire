<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Evaluation;
use App\Models\MatiereClasse;
use App\Models\PeriodeScolaire;
use App\Models\User;
use App\Services\EcoleContext;
use App\Services\EleveService;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Les formulaires CRUD d'évaluations et d'absences utilisent des fermetures
 * `$get`/`$set` dont le type doit être Filament\Schemas\Components\Utilities\
 * (pas Filament\Forms) : ces pages devaient rendre en 500.
 */
class CrudEvaluationsAbsencesTest extends TestCase
{
    use RefreshDatabase;

    private int $ecoleId;

    private int $anneeId;

    private int $classeId;

    private int $periodeId;

    private int $matiereClasseId;

    protected function setUp(): void
    {
        parent::setUp();

        EcoleContext::clear();
        $this->seed();
        EcoleContext::clear();
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();
        $this->actingAs($admin);

        $ecole = Ecole::where('code_ecole', 'EIJ')->firstOrFail();
        $annee = AnneeScolaire::where('ecole_id', $ecole->id)->where('est_active', true)->firstOrFail();
        $classe = Classe::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('nom_classe', '6ème A')->firstOrFail();
        $periode = PeriodeScolaire::where('ecole_id', $ecole->id)->where('annee_scolaire_id', $annee->id)->where('numero_ordre', 1)->firstOrFail();
        $matiereClasse = MatiereClasse::where('ecole_id', $ecole->id)
            ->where('classe_id', $classe->id)
            ->whereHas('matiere', fn ($q) => $q->where('code_matiere', 'MATH'))
            ->firstOrFail();

        $this->ecoleId = $ecole->id;
        $this->anneeId = $annee->id;
        $this->classeId = $classe->id;
        $this->periodeId = $periode->id;
        $this->matiereClasseId = $matiereClasse->id;
    }

    public function test_pages_creation_et_edit_evaluation_se_chargent(): void
    {
        $this->get('/admin/evaluations/create')->assertStatus(200);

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

        $this->get("/admin/evaluations/{$evaluation->id}/edit")->assertStatus(200);
    }

    public function test_pages_creation_et_edit_absence_se_chargent(): void
    {
        $this->get('/admin/absences/create')->assertStatus(200);

        $eleve = app(EleveService::class)->creer(['nom' => 'ZONGO', 'prenom' => 'Fatou', 'date_naissance' => '2012-03-10', 'lieu_naissance' => 'Ouaga', 'sexe' => 'F', 'nationalite' => 'Burkinabè'], $this->ecoleId);
        $inscription = app(InscriptionService::class)->inscrire($eleve, $this->classeId, $this->anneeId, $this->ecoleId);

        $absence = Absence::create([
            'ecole_id' => $this->ecoleId,
            'annee_scolaire_id' => $this->anneeId,
            'periode_scolaire_id' => $this->periodeId,
            'inscription_id' => $inscription->id,
            'date_absence' => '2025-10-15',
            'est_justifiee' => false,
            'motif' => 'Retard',
            'nombre_heures' => 2.5,
        ]);

        $this->get("/admin/absences/{$absence->id}/edit")->assertStatus(200);
    }
}