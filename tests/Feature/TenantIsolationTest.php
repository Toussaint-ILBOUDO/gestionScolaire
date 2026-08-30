<?php

namespace Tests\Feature;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Eleve;
use App\Models\Niveau;
use App\Models\User;
use App\Services\EcoleContext;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Le contexte EcoleContext est statique : il faut le purger AVANT le
        // seeding (sinon le seeder serait filtré par l'école d'un test précédent).
        EcoleContext::clear();

        $this->seed();

        EcoleContext::clear();

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
    }

    public function test_super_admin_peut_lister_les_ecoles(): void
    {
        $superAdmin = User::query()->where('email', 'admin@gestscolaire.bf')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin/ecoles')
            ->assertStatus(200);

        $this->actingAs($superAdmin)
            ->get('/admin/users')
            ->assertStatus(200);
    }

    public function test_admin_ecole_est_bloque_sur_les_ecoles_et_les_utilisateurs(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $this->actingAs($adminEij)
            ->get('/admin/ecoles')
            ->assertStatus(403);

        $this->actingAs($adminEij)
            ->get('/admin/users')
            ->assertStatus(403);
    }

    public function test_admin_ecole_accede_a_sa_liste_d_eleves(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $this->actingAs($adminEij)
            ->get('/admin/eleves')
            ->assertStatus(200);
    }

    public function test_admin_ecole_ne_peut_pas_acceder_a_un_eleve_d_une_autre_ecole(): void
    {
        [$ecoleB, $userB, $eleveB] = $this->creerEcoleIsolation();

        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        // La requête être scopée par école : l'élève de l'autre école est introuvable (404).
        $this->actingAs($adminEij)
            ->get("/admin/eleves/{$eleveB->id}/edit")
            ->assertStatus(404);

        // Et la politique le refuse explicitement.
        $this->assertFalse(Gate::forUser($adminEij)->check('view', $eleveB));
        $this->assertFalse(Gate::forUser($adminEij)->check('update', $eleveB));
        $this->assertFalse(Gate::forUser($adminEij)->check('delete', $eleveB));
    }

    public function test_politique_tenant_accorde_l_acces_aux_enregistrements_de_son_ecole(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $anneeEij = AnneeScolaire::query()
            ->where('ecole_id', $adminEij->ecole_id)
            ->firstOrFail();
        $niveauEij = Niveau::query()
            ->where('ecole_id', $adminEij->ecole_id)
            ->firstOrFail();
        $classeEij = Classe::query()
            ->where('ecole_id', $adminEij->ecole_id)
            ->firstOrFail();

        $eleveEij = Eleve::create([
            'ecole_id' => $adminEij->ecole_id,
            'nom' => 'Zongo',
            'prenom' => 'Awa',
            'date_naissance' => '2012-03-15',
            'lieu_naissance' => 'Ouagadougou',
            'sexe' => 'F',
            'nationalite' => 'Burkinabè',
            'adresse_residence' => 'Secteur 30',
        ]);

        $this->assertTrue(Gate::forUser($adminEij)->check('view', $eleveEij));
        $this->assertTrue(Gate::forUser($adminEij)->check('update', $eleveEij));
        $this->assertTrue(Gate::forUser($adminEij)->check('delete', $eleveEij));
        $this->assertTrue(Gate::forUser($adminEij)->check('viewAny', $anneeEij));
        $this->assertTrue(Gate::forUser($adminEij)->check('view', $classeEij));
        $this->assertTrue(Gate::forUser($adminEij)->check('create', Eleve::class));
    }

    public function test_super_admin_a_un_acces_global_sauf_creation_tenant(): void
    {
        [$ecoleB, $userB, $eleveB] = $this->creerEcoleIsolation();

        $superAdmin = User::query()->where('email', 'admin@gestscolaire.bf')->firstOrFail();

        $this->assertTrue(Gate::forUser($superAdmin)->check('viewAny', Eleve::class));
        $this->assertTrue(Gate::forUser($superAdmin)->check('view', $eleveB));
        $this->assertTrue(Gate::forUser($superAdmin)->check('update', $eleveB));
        $this->assertTrue(Gate::forUser($superAdmin)->check('delete', $eleveB));
        $this->assertTrue(Gate::forUser($superAdmin)->check('delete', Ecole::class));

        // Sans école de rattachement, le super-admin ne peut PAS créer une donnée tenant.
        $this->assertFalse(Gate::forUser($superAdmin)->check('create', Eleve::class));
        $this->assertTrue(Gate::forUser($superAdmin)->check('create', Ecole::class));
    }

    public function test_services_de_services_rejettent_les_relations_cross_tenant(): void
    {
        [$ecoleB, $userB, $eleveB] = $this->creerEcoleIsolation();

        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $eleveEij = Eleve::create([
            'ecole_id' => $adminEij->ecole_id,
            'nom' => 'Ouédraogo',
            'prenom' => 'Issa',
            'date_naissance' => '2011-07-22',
            'lieu_naissance' => 'Bobo-Dioulasso',
            'sexe' => 'M',
            'nationalite' => 'Burkinabè',
        ]);

        $anneeB = AnneeScolaire::create([
            'ecole_id' => $ecoleB->id,
            'libelle' => '2026-2027',
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-06-30',
            'est_active' => true,
        ]);
        $niveauB = Niveau::create([
            'ecole_id' => $ecoleB->id,
            'libelle' => '6ème',
            'cycle' => 'COLLEGE',
            'ordre_niveau' => 1,
        ]);
        $classeB = Classe::create([
            'ecole_id' => $ecoleB->id,
            'annee_scolaire_id' => $anneeB->id,
            'niveau_id' => $niveauB->id,
            'nom_classe' => '6ème B',
            'capacite_max' => 40,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        app(InscriptionService::class)->inscrire($eleveEij, $classeB->id, $anneeB->id, $ecoleB->id);
    }

    public function test_scope_ecole_isole_les_donnees_par_ecole(): void
    {
        [, , $eleveB] = $this->creerEcoleIsolation();

        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        EcoleContext::set((int) $adminEij->ecole_id);

        $idsEleves = Eleve::query()->pluck('id')->all();

        $this->assertNotContains($eleveB->id, $idsEleves);
    }

    public function test_etats_de_compte_invalides_sont_bloques(): void
    {
        // Un utilisateur avec ecole_id null et rôle admin-ecole est un état interdit.
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        $invalide = User::create([
            'ecole_id' => null,
            'nom' => 'Invalide',
            'prenom' => 'Compte',
            'email' => 'invalide@test.bf',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'statut' => true,
        ]);
        $invalide->syncRoles([User::ROLE_ADMIN_ECOLE]);

        $this->assertFalse($invalide->isSuperAdmin());
        $this->assertFalse($invalide->isAdminEcole());
        $this->assertNull($invalide->roleName());
        $this->assertFalse($invalide->canAccessPanel(\Filament\Panel::make('admin')));

        EcoleContext::set(99999);
        $this->actingAs($invalide)
            ->get('/admin')
            ->assertStatus(403);
    }

    public function test_roles_et_etats_coherents(): void
    {
        $superAdmin = User::query()->where('email', 'admin@gestscolaire.bf')->firstOrFail();
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->isAdminEcole());
        $this->assertSame(User::ROLE_SUPER_ADMIN, $superAdmin->roleName());

        $this->assertTrue($adminEij->isAdminEcole());
        $this->assertFalse($adminEij->isSuperAdmin());
        $this->assertSame(User::ROLE_ADMIN_ECOLE, $adminEij->roleName());

        $this->assertTrue($adminEij->canAccessPanel(\Filament\Panel::make('admin')));
    }

    public function test_admin_ecole_peut_ouvrir_la_page_import(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $this->actingAs($adminEij)
            ->get('/admin/eleves/import')
            ->assertStatus(200);
    }

    public function test_super_admin_n_a_pas_acces_a_la_page_import(): void
    {
        $superAdmin = User::query()->where('email', 'admin@gestscolaire.bf')->firstOrFail();

        // Le super-admin n'a aucun contexte école : l'import lui est refusé.
        $this->actingAs($superAdmin)
            ->get('/admin/eleves/import')
            ->assertStatus(403);
    }

    public function test_contexte_ecole_est_un_middleware_persistant(): void
    {
        $persistants = Livewire::getPersistentMiddleware();

        $this->assertContains(\App\Http\Middleware\SetEcoleContext::class, $persistants);
        $this->assertContains(\App\Http\Middleware\CheckEcoleIsActive::class, $persistants);
    }

    public function test_creation_eleve_via_livewire_update_respecte_le_contexte(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $annee = \App\Models\AnneeScolaire::where('ecole_id', $adminEij->ecole_id)->firstOrFail();
        $classe = \App\Models\Classe::where('ecole_id', $adminEij->ecole_id)
            ->where('nom_classe', '6ème A')
            ->firstOrFail();

        EcoleContext::clear();

        $this->actingAs($adminEij);

        // 1) Rendu initial plein écran : page de création accessible.
        $this->get('/admin/eleves/create')->assertStatus(200);

        // 2) Soumission réelle via la route Livewire (comme le fait le navigateur).
        //    Cette requête ne passe que par les middlewares persistants + « web ».
        $response = $this->postJson(\Livewire\Livewire::getUpdateUri(), [
            '_token' => csrf_token(),
            'components' => [[
                'snapshot' => $this->extractWireSnapshot('/admin/eleves/create', 'CreateEleve'),
                'updates' => [
                    'data.nom' => 'ILBOUDO',
                    'data.prenom' => 'Nicole',
                    'data.date_naissance' => '2011-08-25 00:00:00',
                    'data.lieu_naissance' => 'Kossodo',
                    'data.sexe' => 'F',
                    'data.nationalite' => 'Burkinabè',
                    'data.adresse_residence' => 'Ouagadougou, Secteur 41',
                    'data.classe_id' => $classe->id,
                    'data.date_inscription' => '2026-09-01 00:00:00',
                ],
                'calls' => [[
                    'path' => '',
                    'method' => 'create',
                    'params' => [],
                    'metadata' => [],
                ]],
            ]],
        ], [
            'X-Livewire' => 1,
        ]);

        $response->assertOk();

        $eleve = Eleve::query()->where('nom', 'ILBOUDO')->first();

        $this->assertNotNull($eleve);
        $this->assertEquals($adminEij->ecole_id, $eleve->ecole_id);
        $this->assertEquals($adminEij->ecole_id, EcoleContext::get());

        // L'inscription rapide (classe choisie pendant la création) doit avoir
        // créé une inscription valide dans l'école de l'admin.
        $inscription = $eleve->inscription;
        $this->assertNotNull($inscription, 'L\'inscription rapide n\'a pas été créée.');
        $this->assertEquals($classe->id, $inscription->classe_id);
        $this->assertEquals($annee->id, $inscription->annee_scolaire_id);
        $this->assertEquals('2026-09-01', $inscription->date_inscription->toDateString());
        $this->assertNotNull($inscription->numero_matricule_local);
    }

    private function extractWireSnapshot(string $path, string $componentName): string
    {
        $html = $this->get($path)->getContent();

        preg_match_all('/wire:snapshot="([^"]*)"/', $html, $matches);

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES);

            if (str_contains($snapshot, $componentName)) {
                return $snapshot;
            }
        }

        $this->fail("Snapshot du composant {$componentName} introuvable dans la page {$path}.");
    }

    public function test_toutes_les_listes_chargent_pour_admin_ecole(): void
    {
        $adminEij = User::query()->where('email', 'admin@eij.bf')->firstOrFail();

        $pages = [
            '/admin/annee-scolaires',
            '/admin/classes',
            '/admin/configurations',
            '/admin/eleves',
            '/admin/inscriptions',
            '/admin/matiere-classes',
            '/admin/matieres',
            '/admin/niveaux',
            '/admin/periode-scolaires',
            '/admin/personne-a-contacters',
            '/admin/section-matieres',
        ];

        foreach ($pages as $page) {
            $this->actingAs($adminEij)
                ->get($page)
                ->assertStatus(200);
        }
    }

    /**
     * Créer une deuxième école avec son admin et un élève.
     *
     * @return array{0: Ecole, 1: User, 2: Eleve}
     */
    private function creerEcoleIsolation(): array
    {
        $ecoleB = Ecole::create([
            'code_ecole' => 'IS2',
            'nom_officiel' => 'École Test Isolation',
            'sigle' => 'TI',
            'statut' => true,
            'adresse_physique' => 'Ouagadougou',
            'telephone_principal' => '+226 00 00 00 00',
            'email_contact' => 'contact@ti.bf',
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($ecoleB->id);

        $userB = User::create([
            'ecole_id' => $ecoleB->id,
            'nom' => 'Admin',
            'prenom' => 'TI',
            'email' => 'admin@ti.bf',
            'password' => \Illuminate\Support\Facades\Hash::make('Password123!'),
            'statut' => true,
        ]);
        $userB->syncRoles([User::ROLE_ADMIN_ECOLE]);

        $eleveB = Eleve::create([
            'ecole_id' => $ecoleB->id,
            'nom' => 'Kaboré',
            'prenom' => 'Safiatou',
            'date_naissance' => '2013-01-10',
            'lieu_naissance' => 'Koudougou',
            'sexe' => 'F',
            'nationalite' => 'Burkinabè',
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        return [$ecoleB, $userB, $eleveB];
    }
}