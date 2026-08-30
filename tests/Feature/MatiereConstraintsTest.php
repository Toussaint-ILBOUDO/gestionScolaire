<?php

namespace Tests\Feature;

use App\Filament\Resources\MatiereResource\Pages\CreateMatiere;
use App\Filament\Resources\MatiereResource\Pages\EditMatiere;
use App\Models\Matiere;
use App\Models\SectionMatiere;
use App\Models\User;
use App\Services\EcoleContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MatiereConstraintsTest extends TestCase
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

    private function connexionAdmin(): User
    {
        $admin = User::where('email', 'admin@eij.bf')->firstOrFail();

        $this->actingAs($admin);
        EcoleContext::set($admin->ecole_id);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $admin;
    }

    public function test_convertir_une_matiere_simple_en_composite_ne_viole_pas_les_contraintes(): void
    {
        $this->connexionAdmin();

        $exp = Matiere::where('code_matiere', 'FR-EXP')->firstOrFail();

        Livewire::test(EditMatiere::class, ['record' => $exp->getRouteKey()])
            ->fillForm(['type_matiere' => 'COMPOSITE'])
            ->call('save')
            ->assertHasNoFormErrors();

        $exp->refresh();

        $this->assertSame('COMPOSITE', $exp->type_matiere);
        $this->assertNull($exp->matiere_parent_id);
        $this->assertNull($exp->coefficient_intrinseque);
    }

    public function test_une_matiere_simple_sans_parent_a_un_coefficient_nul(): void
    {
        $this->connexionAdmin();

        $exp = Matiere::where('code_matiere', 'FR-EXP')->firstOrFail();

        Livewire::test(EditMatiere::class, ['record' => $exp->getRouteKey()])
            ->fillForm([
                'type_matiere' => 'SIMPLE',
                'matiere_parent_id' => null,
                'coefficient_intrinseque' => '1.500',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($exp->fresh()->coefficient_intrinseque);
        $this->assertNull($exp->fresh()->matiere_parent_id);
    }

    public function test_une_sous_matiere_simple_requiert_un_coefficient_positif(): void
    {
        $this->connexionAdmin();

        $exp = Matiere::where('code_matiere', 'FR-EXP')->firstOrFail();
        $fr = Matiere::where('code_matiere', 'FR')->firstOrFail();

        Livewire::test(EditMatiere::class, ['record' => $exp->getRouteKey()])
            ->fillForm([
                'type_matiere' => 'SIMPLE',
                'matiere_parent_id' => $fr->id,
                'coefficient_intrinseque' => null,
            ])
            ->call('save')
            ->assertHasFormErrors(['coefficient_intrinseque']);
    }

    public function test_creer_une_matiere_composite_ignore_parent_et_coefficient(): void
    {
        $this->connexionAdmin();

        $section = SectionMatiere::firstOrFail();

        Livewire::test(CreateMatiere::class)
            ->fillForm([
                'section_matiere_id' => $section->id,
                'code_matiere' => 'LV2',
                'libelle_court' => 'Langue vivante 2',
                'libelle_long' => 'Langue vivante 2',
                'type_matiere' => 'COMPOSITE',
                'ordre_affichage' => 60,
                'matiere_parent_id' => null,
                'coefficient_intrinseque' => '1.500',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $matiere = Matiere::where('code_matiere', 'LV2')->firstOrFail();

        $this->assertSame('COMPOSITE', $matiere->type_matiere);
        $this->assertNull($matiere->matiere_parent_id);
        $this->assertNull($matiere->coefficient_intrinseque);
    }
}