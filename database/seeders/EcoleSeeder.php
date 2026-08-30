<?php

namespace Database\Seeders;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Ecole;
use App\Models\Matiere;
use App\Models\MatiereClasse;
use App\Models\Niveau;
use App\Models\PeriodeScolaire;
use App\Models\SectionMatiere;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EcoleSeeder extends Seeder
{
    /**
     * Créer une école de test avec toutes ses données de base.
     *
     * Contenu :
     *  - École EIJ
     *  - Utilisateur admin-ecole
     *  - Année scolaire 2025-2026 (active)
     *  - 3 trimestres (T1, T2, T3)
     *  - Niveaux collège et lycée
     *  - Classes
     *  - Sections de matières
     *  - Matières (dont composite Français)
     *  - Affectation des matières aux classes
     */
    public function run(): void
    {
        // Les seeders ne doivent jamais être filtrés par un contexte école résiduel.
        \App\Services\EcoleContext::clear();

        DB::beginTransaction();

        try {
            // === ÉCOLE ===
            $ecole = Ecole::firstOrCreate(
                ['code_ecole' => 'EIJ'],
                [
                    'nom_officiel' => 'Les Écoles Internationales de la Jeunesse',
                    'sigle' => 'EIJ',
                    'devise' => 'Travail — Discipline — Succès',
                    'adresse_physique' => 'Ouagadougou, Burkina Faso',
                    'telephone_principal' => '+226 70 00 00 00',
                    'email_contact' => 'contact@eij.bf',
                    'statut' => true,
                ]
            );

            // === RÔLE ADMIN-ÉCOLE ===
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($ecole->id);
            $roleAdminEcole = Role::firstOrCreate(
                ['name' => 'admin-ecole'],
                ['guard_name' => 'web']
            );

            // === UTILISATEUR ADMIN ÉCOLE ===
            $adminEcole = User::firstOrCreate(
                ['email' => 'admin@eij.bf'],
                [
                    'ecole_id' => $ecole->id,
                    'nom' => 'Admin',
                    'prenom' => 'EIJ',
                    'email_verified_at' => now(),
                    'password' => Hash::make('Password123!'),
                    'statut' => true,
                ]
            );
            $adminEcole->assignRole($roleAdminEcole);

            // === ANNÉE SCOLAIRE 2025-2026 (ACTIVE) ===
            $anneeScolaire = AnneeScolaire::firstOrCreate(
                ['ecole_id' => $ecole->id, 'libelle' => '2025-2026'],
                [
                    'date_debut' => '2025-09-01',
                    'date_fin' => '2026-06-30',
                    'est_active' => true,
                    'est_verrouillee' => false,
                ]
            );

            // === TRIMESTRES ===
            $periodes = [
                ['libelle' => 'Trimestre 1', 'numero_ordre' => 1, 'date_debut' => '2025-09-01', 'date_fin' => '2025-12-20'],
                ['libelle' => 'Trimestre 2', 'numero_ordre' => 2, 'date_debut' => '2026-01-05', 'date_fin' => '2026-03-31'],
                ['libelle' => 'Trimestre 3', 'numero_ordre' => 3, 'date_debut' => '2026-04-01', 'date_fin' => '2026-06-30'],
            ];

            $periodesCrees = [];
            foreach ($periodes as $periode) {
                $periodesCrees[] = PeriodeScolaire::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'annee_scolaire_id' => $anneeScolaire->id, 'numero_ordre' => $periode['numero_ordre']],
                    [
                        'libelle' => $periode['libelle'],
                        'date_debut' => $periode['date_debut'],
                        'date_fin' => $periode['date_fin'],
                        'est_cloturee' => false,
                    ]
                );
            }

            // === NIVEAUX ===
            $niveauxData = [
                // Collège
                ['libelle' => '6ème', 'cycle' => 'COLLEGE', 'ordre_niveau' => 1],
                ['libelle' => '5ème', 'cycle' => 'COLLEGE', 'ordre_niveau' => 2],
                ['libelle' => '4ème', 'cycle' => 'COLLEGE', 'ordre_niveau' => 3],
                ['libelle' => '3ème', 'cycle' => 'COLLEGE', 'ordre_niveau' => 4],
                // Lycée
                ['libelle' => 'Seconde', 'cycle' => 'LYCEE', 'ordre_niveau' => 5],
                ['libelle' => 'Première', 'cycle' => 'LYCEE', 'ordre_niveau' => 6],
                ['libelle' => 'Terminale', 'cycle' => 'LYCEE', 'ordre_niveau' => 7],
            ];

            $niveaux = [];
            foreach ($niveauxData as $niveauData) {
                $niveaux[$niveauData['libelle']] = Niveau::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'libelle' => $niveauData['libelle']],
                    [
                        'cycle' => $niveauData['cycle'],
                        'ordre_niveau' => $niveauData['ordre_niveau'],
                    ]
                );
            }

            // === CLASSES ===
            $classesData = [
                // 6ème
                ['niveau' => '6ème', 'nom_classe' => '6ème A', 'capacite_max' => 50],
                ['niveau' => '6ème', 'nom_classe' => '6ème B', 'capacite_max' => 50],
                // 5ème
                ['niveau' => '5ème', 'nom_classe' => '5ème A', 'capacite_max' => 45],
                ['niveau' => '5ème', 'nom_classe' => '5ème B', 'capacite_max' => 45],
                // 4ème
                ['niveau' => '4ème', 'nom_classe' => '4ème A', 'capacite_max' => 45],
                // 3ème
                ['niveau' => '3ème', 'nom_classe' => '3ème A', 'capacite_max' => 40],
                // Seconde
                ['niveau' => 'Seconde', 'nom_classe' => 'Seconde A', 'capacite_max' => 40],
                // Première
                ['niveau' => 'Première', 'nom_classe' => 'Première A', 'capacite_max' => 35],
                // Terminale
                ['niveau' => 'Terminale', 'nom_classe' => 'Terminale A', 'capacite_max' => 35],
            ];

            $classes = [];
            foreach ($classesData as $classeData) {
                $classes[$classeData['nom_classe']] = Classe::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'annee_scolaire_id' => $anneeScolaire->id, 'nom_classe' => $classeData['nom_classe']],
                    [
                        'niveau_id' => $niveaux[$classeData['niveau']]->id,
                        'capacite_max' => $classeData['capacite_max'],
                    ]
                );
            }

            // === SECTIONS DE MATIÈRES ===
            $sectionsData = [
                ['libelle' => 'Langues', 'ordre_affichage' => 1],
                ['libelle' => 'Mathématiques et Sciences', 'ordre_affichage' => 2],
                ['libelle' => 'Humanités et Sciences Sociales', 'ordre_affichage' => 3],
                ['libelle' => 'Arts et Éducation Physique', 'ordre_affichage' => 4],
            ];

            $sections = [];
            foreach ($sectionsData as $sectionData) {
                $sections[$sectionData['libelle']] = SectionMatiere::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'libelle' => $sectionData['libelle']],
                    [
                        'ordre_affichage' => $sectionData['ordre_affichage'],
                    ]
                );
            }

            // === MATIÈRES ===

            // --- Français (matière composite) ---
            $francaisParent = Matiere::firstOrCreate(
                ['ecole_id' => $ecole->id, 'code_matiere' => 'FR'],
                [
                    'section_matiere_id' => $sections['Langues']->id,
                    'libelle_court' => 'Français',
                    'libelle_long' => 'Français - Langue et Littérature',
                    'type_matiere' => 'COMPOSITE',
                    'matiere_parent_id' => null,
                    'coefficient_intrinseque' => null,
                    'ordre_affichage' => 1,
                ]
            );

            $sousMatieresFrancais = [
                ['code_matiere' => 'FR-EXP', 'libelle_court' => 'Expression', 'libelle_long' => 'Français - Expression Écrite et Orale', 'ordre_affichage' => 2],
                ['code_matiere' => 'FR-LEC', 'libelle_court' => 'Lecture', 'libelle_long' => 'Français - Lecture et Compréhension', 'ordre_affichage' => 3],
            ];

            foreach ($sousMatieresFrancais as $smData) {
                Matiere::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'code_matiere' => $smData['code_matiere']],
                    [
                        'section_matiere_id' => $sections['Langues']->id,
                        'libelle_court' => $smData['libelle_court'],
                        'libelle_long' => $smData['libelle_long'],
                        'type_matiere' => 'SIMPLE',
                        'matiere_parent_id' => $francaisParent->id,
                        'coefficient_intrinseque' => 1.5,
                        'ordre_affichage' => $smData['ordre_affichage'],
                    ]
                );
            }

            // --- Autres matières (simples) ---
            $autresMatieres = [
                // Langues
                ['section' => 'Langues', 'code' => 'ANG', 'court' => 'Anglais', 'long' => 'Anglais - Langue Vivante', 'coef' => null, 'ordre' => 10],
                // Maths et Sciences
                ['section' => 'Mathématiques et Sciences', 'code' => 'MATH', 'court' => 'Mathématiques', 'long' => 'Mathématiques', 'coef' => null, 'ordre' => 20],
                ['section' => 'Mathématiques et Sciences', 'code' => 'PHY', 'court' => 'Physique', 'long' => 'Physique-Chimie', 'coef' => null, 'ordre' => 21],
                ['section' => 'Mathématiques et Sciences', 'code' => 'SVT', 'court' => 'SVT', 'long' => 'Sciences de la Vie et de la Terre', 'coef' => null, 'ordre' => 22],
                ['section' => 'Mathématiques et Sciences', 'code' => 'INS', 'court' => 'Info-Numérique', 'long' => 'Informatique et Numérique', 'coef' => null, 'ordre' => 23],
                // Humanités
                ['section' => 'Humanités et Sciences Sociales', 'code' => 'HG', 'court' => 'Histoire-Géo', 'long' => 'Histoire-Géographie', 'coef' => null, 'ordre' => 30],
                ['section' => 'Humanités et Sciences Sociales', 'code' => 'PHILO', 'court' => 'Philosophie', 'long' => 'Philosophie', 'coef' => null, 'ordre' => 31],
                ['section' => 'Humanités et Sciences Sociales', 'code' => 'ECM', 'court' => 'ECM', 'long' => 'Éducation Civique et Morale', 'coef' => null, 'ordre' => 32],
                // Arts et EPS
                ['section' => 'Arts et Éducation Physique', 'code' => 'EPS', 'court' => 'EPS', 'long' => 'Éducation Physique et Sportive', 'coef' => null, 'ordre' => 40],
                ['section' => 'Arts et Éducation Physique', 'code' => 'ARTS', 'court' => 'Arts Plastiques', 'long' => 'Arts Plastiques', 'coef' => null, 'ordre' => 41],
            ];

            $matieresMap = ['FR' => $francaisParent]; // On stocke la matière composite française

            foreach ($autresMatieres as $mData) {
                $matieresMap[$mData['code']] = Matiere::firstOrCreate(
                    ['ecole_id' => $ecole->id, 'code_matiere' => $mData['code']],
                    [
                        'section_matiere_id' => $sections[$mData['section']]->id,
                        'libelle_court' => $mData['court'],
                        'libelle_long' => $mData['long'],
                        'type_matiere' => 'SIMPLE',
                        'matiere_parent_id' => null,
                        'coefficient_intrinseque' => $mData['coef'],
                        'ordre_affichage' => $mData['ordre'],
                    ]
                );
            }

            // === AFFECTATION MATIÈRES → CLASSES ===
            // Matières communes à toutes les classes
            $matieresCommunes = ['FR', 'MATH', 'ANG', 'HG', 'ECM', 'EPS'];

            foreach ($classes as $nomClasse => $classe) {
                foreach ($matieresCommunes as $codeMat) {
                    if (isset($matieresMap[$codeMat])) {
                        MatiereClasse::firstOrCreate(
                            [
                                'ecole_id' => $ecole->id,
                                'annee_scolaire_id' => $anneeScolaire->id,
                                'classe_id' => $classe->id,
                                'matiere_id' => $matieresMap[$codeMat]->id,
                            ],
                            [
                                'coefficient' => $matieresMap[$codeMat]->coefficient_intrinseque ?? 1.0,
                                'volume_horaire' => 4.0,
                            ]
                        );
                    }
                }

                // Matières supplémentaires pour le lycée
                $niveauNom = $classe->niveau->libelle;
                if (in_array($niveauNom, ['Seconde', 'Première', 'Terminale'])) {
                    foreach (['PHY', 'SVT', 'PHILO'] as $codeMat) {
                        if (isset($matieresMap[$codeMat])) {
                            MatiereClasse::firstOrCreate(
                                [
                                    'ecole_id' => $ecole->id,
                                    'annee_scolaire_id' => $anneeScolaire->id,
                                    'classe_id' => $classe->id,
                                    'matiere_id' => $matieresMap[$codeMat]->id,
                                ],
                                [
                                    'coefficient' => $matieresMap[$codeMat]->coefficient_intrinseque ?? 1.0,
                                    'volume_horaire' => 3.0,
                                ]
                            );
                        }
                    }
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
