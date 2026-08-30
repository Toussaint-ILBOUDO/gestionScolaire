# 📘 CONCEPTION — SaaS Scolaire Burkinabè
## Cahier des Charges Complet & Technique — V2.0 Final (Scellé)
> **Projet** : Gestion scolaire multi-tenant (15 écoles × ~200 élèves)  
> **Cible** : Administrateurs d'écoles (Burkina Faso / système francophone)  
> **Date** : 25 Août 2026  
> **Statut** : ✅ APPROUVÉ & SCELLÉ — Prêt pour développement  

---

## 1. VISION & PÉRIMÈTRE

Application web SaaS permettant à l'**administrateur unique d'une école** de gérer le cycle complet :

> **Configuration** → **Élèves** → **Notes** → **Calculs** → **Vérification** → **Bulletins** → **Cartes Scolaires**

**Un seul utilisateur par école** (l'admin) se connecte. Les enseignants, élèves et parents n'ont **aucun accès**.

**Échelle visée** : 15 écoles × ~200 élèves = 3 000 élèves maximum.

### 1.1 Ce qui est DANS la V1
- ✅ Création école / année scolaire / trimestres / niveaux / classes
- ✅ Création manuelle des matières groupées par sections (Littérature, Scientifique…)
- ✅ Matières composites (ex: Français = MCL + C&E) avec coefficients intrinsèques
- ✅ Matières par classe avec coefficients spécifiques (Maths coef 6 en 2nde, coef 5 en 1ère…)
- ✅ Ajout simplifié des enseignants (nom + matière + classe, pas de connexion)
- ✅ Import CSV élèves + upload unitaire de photos (pas de ZIP)
- ✅ Inscription automatique des élèves dans une classe pour l'année active
- ✅ Saisie des notes via grille interactive (2 devoirs + 1 composition par matière/trimestre)
- ✅ Import CSV notes + absences
- ✅ Configuration des coefficients globaux (devoir + compo = 1) et valeur point d'absence
- ✅ Calcul des moyennes par matière et générale (batch, à la demande)
- ✅ Fiche de vérification PDF compacte (8 élèves/page A4, rang par matière, nombre d'absences)
- ✅ Bulletin de notes PDF professionnel (1 élève/page A4, design amélioré standard BF)
- ✅ Carte scolaire PDF (A4, 6 cartes recto-verso, design institutionnel BF)
- ✅ Export CSV/Excel des données
- ✅ Absences avec retrait de points automatique sur la moyenne générale
- ✅ Feature "Nouvelle Année" : copie de la configuration de l'année précédente
- ✅ Section "Documents" pour télécharger les PDF déjà générés (trimestre clôturé)

### 1.2 Ce qui est HORS V1
- ❌ Connexion enseignants / élèves / parents
- ❌ Paiement / comptabilité / facturation
- ❌ Application mobile
- ❌ Audit blockchain-style complet
- ❌ Édition de templates HTML par l'école (templates hardcodés mais propres)
- ❌ Vie scolaire complexe (retards, exclusions, disciplines détaillées)
- ❌ Code national d'identité sur la fiche élève
- ❌ QR Code sur les cartes scolaires
- ❌ Import ZIP de photos

---

## 2. STACK TECHNIQUE DÉFINITIVE

| Couche | Technologie | Version | Justification |
|--------|-------------|---------|---------------|
| **Langage** | PHP | 8.3 | Performant, typage fort, écosystème Laravel |
| **Framework** | Laravel | 11.x | ORM Eloquent mature, migrations, queues, auth intégrée |
| **Admin Panel** | FilamentPHP | 3.x | CRUD rapides, tableaux interactifs, grille de saisie intégrable, beau par défaut |
| **Base de données** | PostgreSQL | 16 | `NUMERIC` exact pour les notes (pas d'erreur d'arrondi), CHECK constraints, JSONB, robustesse |
| **Auth** | Laravel Session | — | Un seul rôle "Admin École". Pas de JWT, pas d'API séparée, pas de Sanctum |
| **Import CSV/Excel** | maatwebsite/excel | 3.x | Chunké, validation ligne par ligne, support CSV/Excel |
| **Photos** | Spatie Media Library | — | Upload, redimensionnement, conversion, collection "photos_eleves" |
| **PDF** | Browsershot (Spatie) | — | Rendu Chrome Headless = CSS parfait. Indispensable pour les bulletins et cartes |
| **Queue** | Database driver | — | Suffisant pour 200 élèves/école. Génération PDF en arrière-plan |
| **Multi-tenant** | Global Scope maison | — | `EcoleScope` + Middleware. Pas de package externe lourd (pas stancl/tenancy) |
| **Front** | Blade + AlpineJS | — | Via Filament. Pas de React/Vue séparé pour la V1 |

### 2.1 Pourquoi PostgreSQL et pas MySQL ?
- `NUMERIC(8,3)` pour les notes = calculs décimaux **exactes**. MySQL/MariaDB gèrent mal les arrondis sur FLOAT/DOUBLE.
- `CHECK` constraints natifs (ex: `date_fin > date_debut`, `coefficient > 0`).
- `JSONB` natif pour les configurations futures.
- Partial indexes (`WHERE deleted_at IS NULL`) pour les contraintes d'unicité conditionnelles.
- Meilleure conformité SQL standard.

### 2.2 Pourquoi Browsershot et pas DomPDF ?
- DomPDF ne supporte pas correctement le CSS moderne (flexbox, grid, fonts custom).
- Browsershot utilise Chrome Headless = rendu pixel-perfect, indispensable pour :
  - Les bulletins avec tableaux complexes et bordures fines
  - Les cartes scolaires avec positionnement absolu de la photo
  - Le design institutionnel exigeant

---

## 3. ARCHITECTURE & MULTI-TENANT

### 3.1 Modèle : Schéma partagé avec `ecole_id`
Toutes les tables métier possèdent obligatoirement `ecole_id` (bigint, FK → `ecoles.id`).

### 3.2 Mécanisme
1. **Middleware `SetEcoleContext`** : À la connexion, lit `user->ecole_id` et le stocke dans un singleton `EcoleContext`.
2. **Global Scope `EcoleScope`** : Appliqué automatiquement à tous les modèles ayant `ecole_id`. Filtre `WHERE ecole_id = X` sur toutes les requêtes.
3. **Trait `BelongsToEcole`** : À inclure dans tous les modèles métier. Définit `ecole_id`, applique le scope, et la relation `belongsTo(Ecole::class)`.

### 3.3 Utilisateurs
- **Super Admin** (développeur/toi) : crée les écoles et les comptes admin d'école. Voir toutes les écoles.
- **Admin École** (un seul par école) : gère tout. Pas d'inscription publique.

### 3.4 Sécurité
- **Mot de passe** : 8 caractères minimum, au moins 1 chiffre, 1 lettre, 1 caractère spécial.
- **Session** : 30 minutes d'inactivité avant déconnexion automatique (config Laravel standard).
- **Auth** : Laravel Session classique, pas de JWT.

---

## 4. MODÈLE DE DONNÉES (MCD Final V2)

### 4.1 Conventions
- Toutes les PK : `bigserial` (auto-incrément 64 bits)
- Tous les timestamps : `created_at`, `updated_at` (sauf tables immuables explicitement notées)
- Soft delete (`deleted_at`) sur toutes les entités administratives et référentielles
- **Pas de soft delete** sur : `resultats_matieres`, `resultats_eleves`, `executions_calculs`, `ligne_bulletins` (données historiques immuables)
- Toutes les tables métier : `ecole_id` obligatoire
- **JAMAIS de float/double** pour les notes, coefficients, moyennes. Toujours `decimal()`.

### 4.2 Tables détaillées

#### `ecoles`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| code_ecole | string | UNIQUE |
| nom_officiel | string | — |
| sigle | string | — |
| devise | string | nullable — texte libre saisi par admin |
| adresse_physique | text | — |
| telephone_principal | string | — |
| email_contact | string | CHECK (LIKE '%@%.%') |
| logo_fichier_id | bigint | nullable, FK → fichiers.id ON DELETE SET NULL |
| entete_bulletin_fichier_id | bigint | nullable, FK → fichiers.id ON DELETE SET NULL |
| statut | boolean | default true |
| created_at, updated_at, deleted_at | timestamps | soft delete |

#### `users`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | nullable (null = super-admin) |
| nom, prenom | string | — |
| email | string | UNIQUE INDEX (LOWER(email)) WHERE deleted_at IS NULL |
| password | string | — |
| statut | boolean | default true |
| email_verified_at | timestamp | nullable |
| remember_token | string | nullable |
| created_at, updated_at | timestamps | — |

#### `annee_scolaires`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| libelle | string | ex: "2025-2026" |
| date_debut, date_fin | date | NOT NULL, CHECK (date_fin > date_debut) |
| est_active | boolean | default false |
| est_verrouillee | boolean | default false |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id) WHERE est_active = true AND deleted_at IS NULL |

> **RG : Trimestre clôturé** = lecture seule. Plus de saisie de notes, plus de calcul. Seuls les PDF déjà générés sont téléchargeables via la section "Documents".

#### `periodes_scolaires` (Trimestres T1, T2, T3)
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| libelle | string | ex: "1er Trimestre" |
| numero_ordre | integer | 1, 2, 3 |
| date_debut, date_fin | date | NOT NULL, CHECK (date_fin > date_debut) |
| est_cloturee | boolean | default false |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, numero_ordre) WHERE deleted_at IS NULL |

#### `niveaux`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| libelle | string | ex: "6ème", "3ème", "Terminale" |
| cycle | enum | COLLEGE, LYCEE (PAS PRIMAIRE) |
| ordre_niveau | integer | — |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, libelle) WHERE deleted_at IS NULL |

#### `classes`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| niveau_id | bigint | FK → niveaux.id |
| nom_classe | string | ex: "3ème A" |
| capacite_max | integer | CHECK (capacite_max > 0) — mais pas de validation bloquante à l'import |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, nom_classe) WHERE deleted_at IS NULL |

#### `section_matieres`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| libelle | string | ex: "Littérature", "Scientifique" |
| ordre_affichage | integer | — |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, libelle) WHERE deleted_at IS NULL |

#### `matieres`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| section_matiere_id | bigint | FK → section_matieres.id |
| code_matiere | string | UNIQUE par école |
| libelle_court | string | ex: "Français", "MCL", "C&E" |
| libelle_long | string | ex: "Français — Compréhension & Expression" |
| type_matiere | enum | SIMPLE (default), COMPOSITE |
| matiere_parent_id | bigint | nullable, FK → matieres.id (auto-référence) |
| coefficient_intrinseque | numeric(8,3) | nullable |
| ordre_affichage | integer | — |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **CHECK** | — | type_matiere = 'COMPOSITE' → coefficient_intrinseque IS NULL |
| **CHECK** | — | type_matiere = 'SIMPLE' AND matiere_parent_id IS NOT NULL → coefficient_intrinseque > 0 |
| **CHECK** | — | type_matiere = 'SIMPLE' AND matiere_parent_id IS NULL → coefficient_intrinseque IS NULL |

> **Règle** : Une matière COMPOSITE (ex: Français) n'a pas de notes directes. Elle a des sous-matières (SIMPLE avec `matiere_parent_id`). Les sous-matières ont `coefficient_intrinseque` > 0. Les matières SIMPLE sans parent ont `coefficient_intrinseque` = NULL.

#### `matiere_classes` (association Année + Classe + Matière)
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| classe_id | bigint | FK → classes.id |
| matiere_id | bigint | FK → matieres.id |
| coefficient | numeric(8,3) | CHECK (coefficient > 0) |
| volume_horaire | numeric(8,2) | nullable |
| created_at, updated_at | timestamps | — |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, classe_id, matiere_id) |

> **Règle applicative** : On associe ici les matières SIMPLE (sous-matières). Les COMPOSITES ne sont pas liées directement.

#### `enseignants`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| matricule_enseignant | string | — |
| nom, prenom | string | — |
| specialite_principale | string | nullable |
| statut_professionnel | enum | TITULAIRE, VACATAIRE, STAGIAIRE |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, matricule_enseignant) WHERE deleted_at IS NULL |

#### `affectation_enseignants`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| matiere_classe_id | bigint | FK → matiere_classes.id |
| enseignant_id | bigint | FK → enseignants.id |
| est_titulaire | boolean | default true |
| created_at, updated_at | timestamps | — |

> **Règle** : Les enseignants sont affectés aux sous-matières (MatiereClasse). La matière composite n'a pas d'enseignant direct.

#### `eleves`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| nom, prenom | string | — |
| date_naissance | date | NOT NULL, CHECK (date_naissance <= CURRENT_DATE) |
| lieu_naissance | string | — |
| sexe | enum | M, F |
| nationalite | string | — |
| adresse_residence | text | nullable |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | — | (ecole_id, nom, prenom) |

> **Note** : Pas de `code_national`. Le matricule utilisé sur les documents est `numero_matricule_local` dans `inscriptions`.

#### `personnes_a_contacter`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| eleve_id | bigint | FK → eleves.id ON DELETE CASCADE |
| nom, prenom | string | — |
| relation | enum | PERE, MERE, TUTEUR, AUTRE |
| telephone_principal | string | — |
| telephone_secondaire | string | nullable |
| email | string | nullable |
| profession | string | nullable |
| adresse | text | nullable |
| est_representant_legal | boolean | default false |
| est_contact_urgence | boolean | default false |
| ordre_priorite | integer | CHECK (ordre_priorite > 0) |
| created_at, updated_at | timestamps | — |

#### `inscriptions`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| classe_id | bigint | FK → classes.id |
| eleve_id | bigint | FK → eleves.id |
| date_inscription | date | — |
| statut_inscription | enum | ACTIF, ABANDON, EXCLU, TRANSFERE |
| numero_matricule_local | string | Matricule interne de l'école, généré auto |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, eleve_id) WHERE deleted_at IS NULL |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, numero_matricule_local) WHERE deleted_at IS NULL |

> **Génération matricule** : `{annee}{numero_sequentiel_4chiffres}` ex: 20250001, 20250002… Unique par école et par année.

#### `evaluations`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| classe_id | bigint | FK → classes.id |
| matiere_classe_id | bigint | FK → matiere_classes.id |
| type_evaluation | enum | DEVOIR_1, DEVOIR_2, COMPOSITION |
| titre | string | nullable |
| note_maximale | numeric(8,3) | default 20, CHECK (note_maximale > 0) |
| date_evaluation | date | — |
| statut_evaluation | enum | BROUILLON, OUVERTE, FERMEE |
| cree_par_user_id | bigint | FK → users.id |
| created_at, updated_at | timestamps | — |
| **Index** | — | (ecole_id, annee_scolaire_id, classe_id, periode_scolaire_id, matiere_classe_id) |

> **Note** : Pas de champ `coefficient` sur les évaluations. Les coefficients sont globaux (configurations) ou par matière (MatiereClasse).

#### `notes`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| classe_id | bigint | FK → classes.id |
| evaluation_id | bigint | FK → evaluations.id |
| inscription_id | bigint | FK → inscriptions.id |
| valeur_note | numeric(8,3) | nullable |
| statut_presence | enum | PRESENT, DISPENSE |
| appreciation | text | nullable |
| saisi_par_user_id | bigint | FK → users.id |
| created_at, updated_at, deleted_at | timestamps | soft delete |
| **Index** | UNIQUE | (evaluation_id, inscription_id) |
| **CHECK** | — | statut_presence = 'PRESENT' → valeur_note IS NOT NULL AND valeur_note BETWEEN 0 AND 20 |
| **CHECK** | — | statut_presence = 'DISPENSE' → valeur_note IS NULL |

> **Règle** : Si l'élève est absent à une évaluation (justifié ou non), l'admin saisit **0** comme note. Seul le statut DISPENSE exclut la matière du calcul. Les absences (heures) sont gérées dans la table `absences`.

#### `absences`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| inscription_id | bigint | FK → inscriptions.id |
| nombre_heures | numeric(8,2) | CHECK (nombre_heures > 0) |
| est_justifiee | boolean | default false |
| date_absence | date | — |
| motif | text | nullable |
| created_at, updated_at | timestamps | — |

> **Règle** : Seules les absences **non justifiées** pénalisent la moyenne générale (heures × valeur_point_absence). Les absences sont cumulées par élève et par trimestre.

#### `configurations`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| annee_scolaire_id | bigint | nullable, FK → annee_scolaires.id |
| cle | string | — |
| valeur | text | — |
| type_valeur | enum | STRING, INTEGER, FLOAT, BOOLEAN, JSON |
| created_at, updated_at | timestamps | — |
| **Index** | UNIQUE | (ecole_id, cle) WHERE annee_scolaire_id IS NULL |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, cle) WHERE annee_scolaire_id IS NOT NULL |
| **Clés utilisées** | — | `coef_devoir`, `coef_composition`, `valeur_point_absence` |

> **Règle** : Les configurations peuvent être globales (annee_scolaire_id IS NULL) ou par année scolaire.

#### `executions_calculs`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| classe_id | bigint | FK → classes.id |
| coef_devoir_snapshot | numeric(8,3) | — |
| coef_composition_snapshot | numeric(8,3) | — |
| valeur_point_absence_snapshot | numeric(8,3) | — |
| empreinte_sha256 | string | length 64 |
| statut | enum | EN_COURS, SUCCES, ECHEC |
| est_canonique | boolean | default false |
| execute_par_user_id | bigint | FK → users.id |
| created_at | timestamp | — |
| **Index** | UNIQUE | (ecole_id, annee_scolaire_id, periode_scolaire_id, classe_id) WHERE est_canonique = true |

> **Note** : Pas de `updated_at`. Table immuable. Dans le modèle Eloquent : `public $timestamps = false;` + gérer `created_at` manuellement.

#### `resultats_matieres`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| execution_calcul_id | bigint | FK → executions_calculs.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| inscription_id | bigint | FK → inscriptions.id |
| matiere_classe_id | bigint | FK → matiere_classes.id |
| moyenne_interro_devoir | numeric(8,3) | nullable (moyenne D1+D2) |
| note_composition | numeric(8,3) | nullable |
| moyenne_matiere | numeric(8,3) | pondérée devoir/compo |
| coefficient_applique | numeric(8,3) | CHECK (coefficient_applique > 0) |
| rang_matiere | integer | nullable |
| created_at | timestamp | — |
| **Index** | UNIQUE | (execution_calcul_id, inscription_id, matiere_classe_id) |

> **Note** : Pas de `updated_at`. Table immuable.

#### `resultats_eleves`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| execution_calcul_id | bigint | FK → executions_calculs.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| inscription_id | bigint | FK → inscriptions.id |
| total_points | numeric(12,4) | — |
| total_coefficients | numeric(12,4) | CHECK (total_coefficients > 0) |
| moyenne_generale_brute | numeric(8,3) | — |
| penalite_absence | numeric(8,3) | default 0 |
| moyenne_generale_finale | numeric(8,3) | — |
| rang | integer | nullable |
| mention_academique | enum | EXCELLENT, TRES_BIEN, BIEN, ASSEZ_BIEN, PASSABLE, INSUFFISANT, nullable |
| est_classable | boolean | default true |
| created_at | timestamp | — |
| **Index** | UNIQUE | (execution_calcul_id, inscription_id) |

> **Note** : Pas de `updated_at`. Table immuable.

#### `bulletins`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| periode_scolaire_id | bigint | FK → periodes_scolaires.id |
| inscription_id | bigint | FK → inscriptions.id |
| classe_id | bigint | FK → classes.id |
| execution_calcul_id | bigint | FK → executions_calculs.id |
| numero_version | integer | default 1, CHECK (numero_version > 0) |
| est_version_active | boolean | default true |
| statut | enum | BROUILLON, CALCULE, VERIFIE, CERTIFIE |
| est_verrouille | boolean | default false |
| nom_eleve_snapshot, prenom_eleve_snapshot | string | — |
| matricule_eleve_snapshot | string | — |
| nom_classe_snapshot, nom_niveau_snapshot, annee_scolaire_snapshot | string | — |
| conduite | string | nullable — saisi par admin par élève |
| appreciation_conseil | text | nullable |
| decision_conseil | string | nullable |
| avertissement_pour | text | nullable |
| blame_pour | text | nullable |
| autres_observations | text | nullable |
| certifie_par_user_id | bigint | nullable, FK → users.id |
| date_certification | timestamp | nullable |
| created_at, updated_at | timestamps | — |
| **Index** | UNIQUE | (inscription_id, periode_scolaire_id, numero_version) |
| **Index** | UNIQUE | (inscription_id, periode_scolaire_id) WHERE est_version_active = true |
| **CHECK** | — | (statut = 'CERTIFIE' AND certifie_par_user_id IS NOT NULL AND date_certification IS NOT NULL) OR (statut <> 'CERTIFIE') |

> **Workflow** : BROUILLON → CALCULE → VERIFIE → CERTIFIE. **Pas de retour en arrière possible.**
> **Certification** : Vérifier la complétude des notes avant (toutes les matières ont D1, D2, Compo pour tous les élèves classables).

#### `ligne_bulletins`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| bulletin_id | bigint | FK → bulletins.id ON DELETE CASCADE |
| matiere_id | bigint | FK → matieres.id |
| section_matiere_id | bigint | FK → section_matieres.id |
| enseignant_id | bigint | nullable, FK → enseignants.id |
| nom_matiere_snapshot | string | — |
| nom_section_snapshot | string | — |
| nom_enseignant_snapshot | string | nullable |
| coefficient_snapshot | numeric(8,3) | CHECK (coefficient_snapshot > 0) |
| moyenne_interro_devoir_snapshot | numeric(8,3) | nullable |
| note_composition_snapshot | numeric(8,3) | nullable |
| moyenne_matiere_snapshot | numeric(8,3) | — |
| rang_matiere_snapshot | integer | nullable |
| ordre_affichage | integer | CHECK (ordre_affichage > 0) |
| created_at | timestamp | — |
| **Index** | UNIQUE | (bulletin_id, matiere_id) |
| **Index** | UNIQUE | (bulletin_id, ordre_affichage) |

> **Note** : Pas de `updated_at`. Table immuable. Pas de colonne `appreciation_enseignant` (appréciation calculée automatiquement selon les seuils).

#### `cartes_scolaires`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| annee_scolaire_id | bigint | FK → annee_scolaires.id |
| inscription_id | bigint | FK → inscriptions.id |
| numero_carte | string | — |
| type_demande | enum | INITIALE, DUPLICATA, RENOUVELLEMENT |
| statut_impression | enum | NON_IMPRIMEE, IMPRIMEE |
| created_at, updated_at | timestamps | — |
| **Index** | UNIQUE | (ecole_id, numero_carte) |
| **Format** | — | `{numero_matricule_local}-{sigle_ecole}-{annee_fin}` ex: `14891-EIJ-2026` |

#### `fichiers`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id ON DELETE CASCADE |
| nom_original | string | — |
| nom_stockage | string | — |
| chemin_relatif | string | — |
| mime_type | string | — |
| taille_octets | bigint | CHECK (taille_octets > 0) |
| hash_sha256 | string | length 64 |
| cree_par_user_id | bigint | FK → users.id |
| created_at, updated_at | timestamps | — |
| **Index** | UNIQUE | (ecole_id, hash_sha256) |

> **Flux FK** :
> - `ecoles.logo_fichier_id` → `fichiers.id` ON DELETE SET NULL
> - `ecoles.entete_bulletin_fichier_id` → `fichiers.id` ON DELETE SET NULL
> - `fichiers.ecole_id` → `ecoles.id` ON DELETE CASCADE
> Si on supprime un fichier → les refs dans `ecoles` passent à NULL (SET NULL).
> Si on supprime une école → tous ses fichiers sont supprimés (CASCADE).

#### `imports`
| Colonne | Type | Contraintes |
|---------|------|-------------|
| id | bigserial | PK |
| ecole_id | bigint | FK → ecoles.id |
| type | enum | ELEVES, NOTES, ABSENCES |
| nom_fichier | string | — |
| statut | enum | TELECHARGE, EN_COURS, ANOMALIE, VALIDE, TERMINE, ECHEC |
| total_lignes, lignes_ok, lignes_ko | integer | CHECK >= 0 |
| message_erreur | text | nullable |
| importe_par_user_id | bigint | FK → users.id |
| created_at, updated_at | timestamps | — |


---

## 5. RÈGLES DE CALCUL EXACTES

### 5.1 Configuration globale (par année scolaire)
- `coef_devoir` + `coef_composition` = 1.00
- `valeur_point_absence` : points retirés par heure d'absence **non justifiée**

### 5.2 Par matière SIMPLE (sous-matière)
```
Moyenne Devoirs = (Note_D1 + Note_D2) / 2
Moyenne Matière = (Moyenne_Devoirs × coef_devoir) + (Note_Compo × coef_composition)
```
> **Règle absolue** : Si une note est manquante (D1, D2 ou Compo), le calcul ne peut pas être lancé. Toutes les notes doivent être saisies pour tous les élèves classables.
> Si l'élève est absent à une évaluation → l'admin saisit **0**. Seul le statut DISPENSE exclut la matière.

### 5.3 Par matière COMPOSITE (ex: Français)
```
Français a 2 sous-matières :
  - MCL (coef_intrinseque = 1)
  - C&E (coef_intrinseque = 2)

Pour chaque sous-matière, calculer Moyenne_Matière comme en 5.2.

Moyenne_Français = (Moy_MCL × 1 + Moy_C&E × 2) / (1 + 2)
```

**Dans le bulletin** :
- On affiche d'abord les sous-matières (MCL, C&E) avec leurs notes et coefs
- Puis une ligne **"Français"** (la composite) avec sa moyenne calculée
- Le coefficient de Français dans le total général = somme des `coefficient_intrinseque` des sous-matières
- Le coefficient affiché sur le bulletin pour Français = cette somme

### 5.4 Par élève — Moyenne Générale
```
matieres_actives = toutes les MatiereClasse de la classe

POUR chaque matiere_classe:
  matiere = matiere_classe.matiere

  SI matiere.type == 'COMPOSITE':
    # Déjà calculé via ses sous-matières
    moyenne = moyenne_composite_calculée
    coef = somme(coef_intrinseque des sous-matières)

  SINON (matière simple):
    SI l'élève a statut_presence = 'DISPENSE' pour cette matière:
      # Exclure totalement du calcul
      SAUTER cette matière (pas dans total_points ni total_coef)
      # Sur le bulletin : afficher la matière avec tirets "—"
    SINON:
      moyenne = calcul classique (5.2)
      coef = matiere_classe.coefficient

  total_points += moyenne × coef
  total_coefficients += coef

Moyenne Générale Brute = total_points / total_coefficients
Pénalité Absence = heures_absences_non_justifiees × valeur_point_absence
Moyenne Générale Finale = Moyenne_Générale_Brute - Pénalité_Absence
```

### 5.5 Mention (Moyenne Générale Finale)

| Moyenne Finale | Mention |
|----------------|---------|
| ≥ 18.00 | Excellent |
| ≥ 16.00 | Très Bien |
| ≥ 14.00 | Bien |
| ≥ 12.00 | Assez Bien |
| ≥ 10.00 | Passable |
| < 10.00 | Insuffisant |

### 5.6 Appréciation par matière (calculée automatiquement)

| Moyenne Matière | Appréciation |
|-----------------|--------------|
| 18,00 – 20,00 | Excellent |
| 16,00 – 17,99 | Très bien |
| 14,00 – 15,99 | Bien |
| 12,00 – 13,99 | Assez bien |
| 10,00 – 11,99 | Passable |
| 08,00 – 09,99 | Insuffisant |
| 06,00 – 07,99 | Très insuffisant |
| 00,00 – 05,99 | Médiocre |

> **Règle** : L'appréciation par matière est **calculée automatiquement** selon ces seuils. Pas de saisie manuelle. Pas de colonne `appreciation_enseignant` dans `ligne_bulletins`.

### 5.7 Rang
- Par classe et par trimestre
- Rang dense : 1, 2, 2, 4… (pas de trous en cas d'égalité)
- Élèves non classables (`est_classable = false`) ne sont pas dans le rang

### 5.8 Distinctions (se cumulent)

| Distinction | Condition |
|-------------|-----------|
| **Tableau d'Honneur** | Moyenne finale ≥ 16.00 |
| **Encouragement** | Moyenne finale ≥ 14.00 et < 16.00 |
| **Félicitation** | Moyenne finale ≥ 17.00 |

> **Règle** : Les distinctions se cumulent. Un élève avec 17,50 peut avoir Tableau d'Honneur + Félicitation cochés.

### 5.9 Dispensé
Si un élève est **dispensé** d'une matière (ex: EPS pour raison médicale) :
- `statut_presence = 'DISPENSE'` dans `notes`
- Cette matière est **totalement exclue** du calcul de sa moyenne générale
- Sur le bulletin et la fiche de vérif : la matière apparaît avec des **tirets "—"** dans toutes les colonnes de notes
- Le coefficient de cette matière n'est pas compté dans son `total_coefficients`
- Mais le coefficient est **affiché** sur le bulletin (pour information)

### 5.10 Moyenne de la classe
- Moyenne des moyennes finales de tous les élèves **classables** (`est_classable = true`)
- Élèves exclus, abandons, non classables = exclus de cette moyenne

### 5.11 Élève exclu / non classable
- `est_classable = false` (dans `resultats_eleves`) ou `statut_inscription = 'EXCLU'`
- Plus de saisie de notes possible
- Ne fait pas partie des rangs
- Ne fait pas partie de la moyenne de classe
- Les bulletins déjà générés restent inchangés

---

## 6. WORKFLOWS MÉTIERS

### WF1 : Configuration initiale
```
Super Admin crée École + compte Admin
    ↓
Admin École se connecte
    ↓
Crée Année Scolaire (ex: 2025-2026) + active-la
    ↓
Crée 3 Trimestres (T1, T2, T3)
    ↓
Crée Niveaux (6ème, 5ème… Terminale) — cycle COLLEGE ou LYCEE
    ↓
Crée Classes (6ème A, 6ème B…)
    ↓
Crée Sections (Littérature, Scientifique, Sport & Loisir…)
    ↓
Crée Matières :
    - Français (COMPOSITE)
    - MCL (SIMPLE, parent=Français, coef_intrinseque=1)
    - C&E (SIMPLE, parent=Français, coef_intrinseque=2)
    - Maths, PC, HG, SVT, Anglais, EPS, Ed.Civ. (SIMPLE)
    ↓
Associe Matières aux Classes (MatiereClasse) avec coefficients
    ↓
Configure : coef_devoir (ex: 0.40) + coef_compo (0.60) + valeur_point_absence (0.05)
    ↓
Ajoute Enseignants (nom, matière, classe)
    ↓
Upload logo école et entête bulletin (via CRUD École)
```

### WF2 : Nouvelle année scolaire (réutilisation)
```
Admin clique "Nouvelle Année Scolaire"
    ↓
Saisit libellé et dates
    ↓
Système propose : "Copier la configuration de [Année précédente] ?"
    ↓
Si OUI :
  - Réutilise : Niveaux, Sections, Matières (mêmes IDs)
  - Duplique : Classes (nouvelles instances pour la nouvelle année)
  - Duplique : MatiereClasse (matières + coefs par classe, nouvelles instances)
  - Duplique : AffectationEnseignant (nouvelles instances, mêmes enseignants)
Admin modifie ce qui change (ajoute une matière, change un coef)
    ↓
Les élèves ne sont PAS dupliqués. Réinscription manuelle ou import CSV.
```

### WF3 : Import & Inscription Élèves
```
Import CSV élèves (format ci-dessous)
    ↓
Création Eleve + PersonneAContacter
    ↓
Inscription automatique dans la classe pour l'année active
    ↓
Génération auto du numero_matricule_local : {annee}{seq_4chiffres}
    ↓
Upload photos unitaire (drag & drop) par élève
    ↓
Spatie Media Library associe la photo à l'élève
```

**Format CSV Import Élèves** :
- Délimiteur : point-virgule (`;`)
- Encodage : UTF-8 avec BOM (pour Excel)
- En-têtes : `nom;prenom;date_naissance;lieu_naissance;sexe;nationalite;classe;nom_parent;telephone_parent;email_parent;relation_parent;adresse`
- Date : `JJ/MM/AAAA` ou `AAAA-MM-JJ`
- Sexe : `M` ou `F`
- Relation : `PERE`, `MERE`, `TUTEUR`, `AUTRE`

### WF4 : Saisie des Notes
```
Admin sélectionne : Classe + Trimestre + Matière
    ↓
Grille interactive s'affiche :
  Lignes = Élèves (photo miniature + nom + matricule)
  Colonnes = Devoir 1 | Devoir 2 | Composition
    ↓
Saisie inline (input number, step 0.25), validation temps réel 0-20
    ↓
Si l'élève est dispensé → checkbox "Dispensé" qui grise la ligne
    ↓
Si l'élève est absent → l'admin saisit 0 (pas de statut absent séparé)
    ↓
Couleurs : < 10 rouge, 10-12 orange, > 12 noir
    ↓
Bouton "Enregistrer" (transaction DB)
```

> **Règle** : Les évaluations D1, D2, Compo existent déjà (créées automatiquement ou manuellement). La grille les affiche. Toutes les notes doivent être saisies avant de pouvoir lancer un calcul.

### WF5 : Import CSV Notes & Absences

**Format CSV Import Notes** :
- Délimiteur : point-virgule (`;`)
- Encodage : UTF-8 avec BOM
- En-têtes : `matricule_local;matiere;trimestre;D1;D2;compo`
- La matière est identifiée par son `code_matiere` ou `libelle_court`
- Le trimestre par son `numero_ordre` (1, 2, 3) ou `libelle`

**Format CSV Import Absences** :
- Délimiteur : point-virgule (`;`)
- Encodage : UTF-8 avec BOM
- En-têtes : `matricule_local;date;heures;justifiee;motif`
- Date : `JJ/MM/AAAA`
- Justifiée : `OUI` ou `NON`

```
Import CSV
    ↓
Validation ligne par ligne, rapport d'erreurs
    ↓
Import chunké (100 lignes/paquet)
```

### WF6 : Calcul & Vérification
```
Admin clique "Calculer les moyennes" (Classe + Trimestre)
    ↓
Vérification complétude : Tous les élèves classables ont D1, D2, Compo pour toutes les matières ?
    ↓
Si incomplet → message d'erreur listant les notes manquantes
    ↓
Si complet → Batch transactionnel :
  - Moyennes matières (simples + composites)
  - Moyenne générale, pénalités absences, rangs, mentions
  - Stockage dans ResultatMatiere + ResultatEleve
  - Création ExecutionCalcul (empreinte SHA des paramètres)
    ↓
Génération Fiche de Vérification PDF (8 élèves/page A4, 2 colonnes)
    ↓
Téléchargement PDF pour distribution manuelle aux élèves/parents
    ↓
Si erreur signalée : Admin corrige les notes → Recalcul → Nouvelle fiche
```

### WF7 : Bulletins
```
Quand notes vérifiées :
    ↓
Admin saisit par élève (recherche par nom ou matricule) :
  - Conduite (texte libre : "Bien", "Passable"…)
  - Avertissement pour (texte libre)
  - Blâme pour (texte libre)
  - Autres observations
  - Appréciation du Conseil
    ↓
Génération Bulletins PDF (1 élève/page A4)
    ↓
Admin visualise un aperçu du 1er bulletin
    ↓
Si OK : génération complète de la classe
    ↓
Certification (verrouillage immuable)
```

### WF8 : Cartes Scolaires
```
Sélection Classe
    ↓
Génération PDF cartes (A4, 6 cartes/page, Recto-Verso)
    ↓
Recto : Photo, identité, matricule, classe, année, numéro carte
Verso : Logo/drapeau BF, contacts école, validité, devise
    ↓
Impression + découpe
```

### WF9 : Trimestre clôturé
```
Admin clôture le trimestre
    ↓
Plus de saisie de notes possible
    ↓
Section "Documents" dans Filament
    ↓
Liste des PDF déjà générés (bulletins, fiches, cartes) téléchargeables
```

---

## 7. SPÉCIFICATIONS ÉCRANS (Filament)

### 7.1 Dashboard Admin École
- Cartes stats : Effectif total, Effectif par classe, Dernière moyenne générale calculée
- Actions rapides : "Saisir notes", "Importer CSV", "Générer fiches", "Générer bulletins"
- Alertes : Trimestre non cloturé, Notes manquantes, Absences non justifiées

### 7.2 Grille de Saisie des Notes (Écran Critique)
**URL** : `/admin/notes/saisie`

- **Filtres sticky** : Sélecteur Classe | Sélecteur Trimestre | Sélecteur Matière
- **Tableau** :
  - Colonne fixe : Photo (30×30px ronde) + Nom + Matricule
  - Colonnes éditables : D1 (input number, step 0.25) | D2 | Compo
  - Colonne checkbox : "Dispensé" (grise la ligne si cochée)
  - Colonne calculée : Moy. Devoirs (temps réel, non éditable)
- **Validation JS** :
  - Si "Dispensé" coché → inputs disabled, valeur effacée
  - Si note > 20 ou < 0 → bordure rouge + message
- **Toolbar** : "Enregistrer tout" | "Importer CSV" | "Voir absences"

### 7.3 Configuration Coefficients
- Deux champs : `% Devoir` (slider 0-100) et `% Composition` (auto-calculé 100 - %D)
- Input : `Valeur point d'absence` (ex: 0.05)
- Validation : somme = 100%
- Bouton "Appliquer" → met à jour `configurations` pour l'année active

### 7.4 Saisie Conduite & Distinctions (avant bulletin)
- Recherche élève par nom ou matricule
- Champs par élève : Conduite, Avertissement, Blâme, Observations, Appréciation Conseil
- Interface type formulaire Filament avec recherche rapide

---

## 8. SPÉCIFICATIONS PDF

### 8.1 FICHE DE VÉRIFICATION

**Format** : A4 Portrait, marges 8mm  
**Layout** : 2 colonnes, 4 fiches par colonne = **8 fiches par page**  
**Police** : 8pt, interligne compact  
**Bordures** : fines noires (1px)

**Contenu par fiche** :
```
┌──────────────────────────────────────────┐
│ ÉCOLE [NOM ÉCOLE]                        │
│ Nom : ILBOUDO                            │
│ Prénom : Sibri Pendwende Toussaint       │
│ Classe : 3e   Année : 2025-2026          │
│ FICHE VÉRIFICATION — 1er TRIMESTRE       │
├──────────┬────┬────┬─────┬────┬────┬────┤
│ Matière  │ N1 │ N2 │Moy.D│Comp│Moy.│Rang│
├──────────┼────┼────┼─────┼────┼────┼────┤
│ Maths    │14,5│12,0│13,25│15,0│14,3│ 3  │
│ Fr(MCL)  │12,5│14,0│13,25│13,0│13,0│ 8  │
│ Fr(C&E)  │14,0│13,5│13,75│14,5│14,0│ 5  │
│ Fr(Moy)  │    │    │13,50│    │13,5│ 6  │
│ PC       │13,0│15,5│14,25│12,5│13,3│ 2  │
│ HG       │11,5│14,0│12,75│13,0│12,9│ 9  │
│ SVT      │15,0│13,5│14,25│16,0│15,1│ 1  │
│ Anglais  │14,0│12,5│13,25│15,5│14,2│ 4  │
│ EPS      │16,0│15,0│15,50│14,0│14,6│ 7  │
│ Ed.Civ.  │13,5│14,0│13,75│12,0│12,7│ 10 │
├──────────┴────┴────┴─────┴────┴────┴────┤
│ Nombre d'absences : 12 h                 │
└──────────────────────────────────────────┘
```

- **N1, N2** = Devoir 1, Devoir 2
- **Moy.D** = Moyenne des devoirs
- **Comp** = Note composition
- **Moy.** = Moyenne matière pondérée (devoir/compo)
- **Rang** = Position de l'élève dans cette matière (1, 3, 9…)
- **Nombre d'absences** = total heures absences non justifiées (ligne en bas)
- Si **Dispensé** : tiret "—" dans toutes les colonnes de la matière
- Bordures fines, fond blanc, pas de couleur (économie d'encre)

### 8.2 BULLETIN DE NOTES

**Format** : A4 Portrait, marges 15mm  
**Design** : Inspiré du standard burkinabè, modernisé, sobre et institutionnel

#### En-tête (bandeau pleine largeur)
- **Gauche** : Logo école (si uploadé, 80×80px) ou emplacement vide encadré
- **Centre** :
  - Nom officiel école (Arial Black, 14pt, gras)
  - Adresse, Téléphone, Email (9pt, gris foncé)
- **Droite** : Devise école (italique, 9pt) ou "Burkina Faso — Éducation de Qualité"
- Ligne horizontale fine séparatrice (2px, gris #333)

#### Titre
- **BULLETIN DE NOTES** (Arial Black, 16pt, centré, majuscules)
- Sous-titre : "1er Trimestre — Année Scolaire 2025-2026" (12pt, centré)

#### Identité Élève (encadré, fond #F8F9FA, bordure 1px #DEE2E6, padding 8px)
```
Nom : ILBOUDO                          Prénom(s) : Sibri Pendwende Toussaint
Né(e) le : 02/11/2002 à Gonsé          Matricule : 14891
Classe : 1ère D1                       Effectif : 29 élèves
```
- **Pas de photo** sur le bulletin

#### Tableau des Matières (cœur du bulletin)

**Structure** :
- Groupé par **Section** (Littérature, Scientifique, Sport & Loisir…)
- Chaque section a un **en-tête** : libellé en italique gras, fond gris moyen (#E9ECEF), texte noir
- Lignes de matières : fond blanc, alternance blanc/#F8F9FA toutes les 2 lignes
- Bordures : fines noires (1px) partout — imprimable noir/blanc parfaitement

**Colonnes** :
| Matière | Coef. | Cours (D1) | Cours (D2) | Moy. | Compo. | Moy. Mat. | Pondérée | Appréciation | Professeur |

- **Matière** : alignée gauche. Si sous-matière, indentée avec tiret "— MCL", "— C&E". Si matière composite, ligne gras séparée en dessous des sous-matières.
- **Coef.** : centré
- **Notes** : centrées, 2 décimales (14,50)
- **Moy. Devoirs** : gras, centré
- **Moy. Matière** : gras, centré
- **Pondérée** : centré
- **Appréciation** : centré (calculée automatiquement selon les seuils)
- **Professeur** : aligné gauche, 8pt, gris

**Bilan par section** (ligne sous chaque section) :
- Italique, fond gris très clair
- "Bilan [Section]" | Total Coef | — | — | Moy. Section | — | — | Total Pondéré | — | —

**Ligne Totaux** (sous le tableau) :
- Gras, fond gris moyen, bordure épaisse
- "TOTAUX" | Σ Coef | — | — | — | — | — | Σ Pondérées | — | —

#### Bloc Résultats & Conduite (2 colonnes sous le tableau)

**Colonne gauche** (40%) :
```
Conduite : [Bien]
Absences : [12] heures
Pénalités (en points) : [0,60]

Avertissement pour : [Texte saisi par admin]
Blâme pour : [Texte saisi par admin]
Autres observations : [Texte saisi par admin]
```

**Colonne droite** (60%) :
```
Distinctions :
☑ Tableau d'Honneur    ☐ Encouragement    ☐ Félicitation

Moyenne Générale :        16,21 / 20
Mention :                 Très Bien
Rang :                    1er / 29

Moyenne la plus élevée :  16,21 / 20
Moyenne la plus faible :  7,49 / 20
Moyenne de la classe :    10,25 / 20
```
- Moyenne Générale, Mention, Rang : **14pt, gras**
- Distinctions : cases carrées cochées ou vides
- **Pas de ligne "Bonus"**

#### Bas de page
- **Gauche** : "Bulletin imprimé le 14/12/2025" + Réseaux sociaux école
- **Droite** : "Bulletin certifié le [date]" + "Le Directeur" + ligne signature + cachet (placeholder image ronde "Le Directeur")
- Devise école en italique centré tout en bas

### 8.3 CARTE SCOLAIRE

**Format** : A4 Portrait  
**Layout** : 3 colonnes × 2 lignes = **6 cartes par page**  
**Marges d'impression** : 5mm (zone de coupe)

#### Recto (face portée)
```
┌──────────────────────────────┐
│  [LOGO ÉCOLE miniature]      │
│                              │
│      [PHOTO ÉLÈVE]           │
│      (carrée, 3×4 cm)       │
│                              │
│  NOM : ILBOUDO               │
│  PRÉNOM : Sibri P.T.         │
│  MATRICULE : 14891           │
│  CLASSE : 3e                 │
│  ANNÉE : 2025-2026           │
│                              │
│  N° CARTE : 14891-EIJ-2026   │
│                              │
│  ═══════════════════════     │
│      CARTE SCOLAIRE          │
└──────────────────────────────┘
```
- Bordure : 2px gris foncé, coins légèrement arrondis (border-radius 4px)
- Fond : blanc avec watermark très transparent (logo école ou symbole BF, opacité 5%)
- Typographie : Arial/Helvetica, sobriété institutionnelle
- Photo centrée, bordure fine grise
- **Pas de QR Code**

#### Verso (face arrière)
```
┌──────────────────────────────┐
│   [DRAPEAU BURKINA FASO      │
│    ou GRAND LOGO ÉCOLE]      │
│                              │
│   LES ÉCOLES INTERNATIONALES │
│   DE LA JEUNESSE             │
│                              │
│   Adresse : ...              │
│   Tél : ...                  │
│   Email : ...                │
│                              │
│   En cas de perte, veuillez  │
│   rapporter à l'administration│
│                              │
│   Valable pour l'année       │
│   scolaire 2025-2026         │
│                              │
│   ═══════════════════════    │
│   Travail — Discipline —     │
│   Succès                     │
└──────────────────────────────┘
```
- Même layout 3×2
- Fond avec motif géométrique discret (lignes fines diagonales, opacité 3%)
- Couleurs : noir dominant, accents rouge/vert du drapeau BF très sobres (bordures fines)

---

## 9. RÈGLES DE GESTION TRANSVERSALES

| # | Règle |
|---|-------|
| RG1 | Une seule année scolaire active par école à la fois. Plusieurs années inactives peuvent coexister. |
| RG2 | Un élève est inscrit une seule fois par année scolaire (classe unique). |
| RG3 | Les coefficients globaux (devoir/compo) sont configurables par l'admin et modifiables en cours d'année. Chaque calcul stocke les valeurs utilisées (snapshot dans `executions_calculs`). Les calculs déjà faits restent figés. |
| RG4 | Une note est obligatoire si présence = "PRESENT". Elle est entre 0 et 20. Si l'élève est absent, l'admin saisit 0. Seul DISPENSE permet valeur_note = NULL. |
| RG5 | Les notes sont sur 20. Saisie avec décimales (0,25 en 0,25). |
| RG6 | Le calcul des moyennes est **batch** (bouton "Calculer"). Pas de temps réel. |
| RG7 | Un bulletin certifié est **immuable** (`est_verrouille = true`). Toute correction nécessite une nouvelle version. Workflow : BROUILLON → CALCULE → VERIFIE → CERTIFIE (pas de retour). |
| RG8 | La fiche de vérification est générée à la volée, non stockée en base. |
| RG9 | Les absences **non justifiées** (table `absences`) pénalisent la moyenne générale (heures × valeur_point_absence). Les justifiées ne pénalisent pas. Les absences aux évaluations = note 0 (saisie manuelle). |
| RG10 | Un élève **dispensé** d'une matière a cette matière affichée avec des tirets "—" sur le bulletin et la fiche, mais elle est exclue du calcul de sa moyenne générale. Le coefficient est affiché mais non compté. |
| RG11 | L'export CSV/Excel respecte le format d'import (réversibilité). Délimiteur point-virgule, UTF-8 avec BOM. |
| RG12 | Les matières et leur structure (sections, composites) persistent d'année en année. Seules les associations `MatiereClasse` (coefs par classe) sont dupliquées lors de la création d'une nouvelle année. |
| RG13 | Le numéro de carte scolaire suit le format : `{numero_matricule_local}-{sigle_ecole}-{annee_fin}` (ex: `14891-EIJ-2026`). |
| RG14 | Les photos acceptées : JPG, JPEG, PNG, SVG. Taille max : 5 Mo. Upload unitaire uniquement (pas de ZIP). |
| RG15 | Les enseignants n'ont pas de compte utilisateur. Leur nom s'affiche sur le bulletin via `affectation_enseignants`. |
| RG16 | Les données historiques (résultats, bulletins certifiés, exécutions de calcul) ne sont jamais supprimées physiquement. Pas de `updated_at` sur ces tables. |
| RG17 | L'appréciation par matière est calculée automatiquement selon les seuils définis en §5.6. Pas de saisie manuelle. |
| RG18 | Les distinctions (Tableau d'Honneur, Encouragement, Félicitation) se cumulent. |
| RG19 | Les conduite, avertissement, blâme, observations sont saisis par élève individuellement par l'admin. Interface de recherche par nom ou matricule. |
| RG20 | Un trimestre clôturé est en lecture seule. Seuls les PDF déjà générés sont téléchargeables via la section "Documents". |
| RG21 | La moyenne de classe est calculée sur les élèves classables uniquement. |
| RG22 | Les élèves exclus (`statut_inscription = 'EXCLU'` ou `est_classable = false`) ne font pas partie des rangs, de la moyenne classe, et n'ont plus de saisie de notes. |

---

## 10. ROADMAP V1 (10 semaines)

| Sem. | Module | Description |
|------|--------|-------------|
| S1 | **Fondations** | Setup Laravel + PostgreSQL + Filament. Multi-tenant (Scope + Middleware). Migrations complètes. Auth SuperAdmin + AdminÉcole. |
| S2 | **Référentiels** | CRUD École, Année, Trimestres, Niveaux, Classes, Sections, Matières (SIMPLE/COMPOSITE), Enseignants. Feature "Copier configuration année". |
| S3 | **Élèves I** | CRUD Élèves, Personnes à contacter, Inscriptions. Upload photos unitaire. |
| S4 | **Élèves II + Import** | Import CSV élèves. Génération matricules locaux. |
| S5 | **Notes I** | Grille de saisie interactive (Filament custom). CRUD Évaluations. Saisie D1/D2/Compo. |
| S6 | **Notes II + Absences** | Import CSV notes. Gestion absences (saisie + import). Configuration coefs. |
| S7 | **Moteur de calcul** | Service calcul complet. Gestion composites. Dispensé. Pénalités. Rangs. Mentions. Appréciations auto. |
| S8 | **Fiches & Bulletins I** | Génération PDF fiche de vérification (8/page, rang par matière). Template bulletin. Aperçu. |
| S9 | **Bulletins II + Cartes** | Génération bulletins complets. Saisie conduite/distinctions. Cartes scolaires R/V. |
| S10 | **Export & Polish** | Export CSV/Excel. Section Documents. Tests. Corrections. Déploiement. |

---

## 11. GUIDE DES PROMPTS POUR OPENCODE

### Format standard de chaque prompt
1. **RÔLE** : "Tu es un développeur Laravel senior…"
2. **CONTEXTE** : Extrait de ce `CONCEPTION.md`
3. **TÂCHE PRÉCISE** : Une seule responsabilité par prompt
4. **CONTRAINTES** : Versions, patterns, CHECK SQL, packages interdits…
5. **EXEMPLE DE SORTIE** : Structure de fichiers attendue
6. **CHAIN-OF-THOUGHT** : "Explique ton raisonnement étape par étape avant de coder"

### Ordre de génération recommandé
1. Architecture + Multi-tenant + Migrations
2. Modèles Eloquent + Relations
3. Filament Resources (CRUD de base)
4. Grille de saisie des notes (custom Filament)
5. Moteur de calcul
6. Génération PDF Fiche Vérification
7. Génération PDF Bulletin
8. Génération PDF Carte Scolaire
9. Import CSV (Élèves + Notes + Absences)
10. Export CSV/Excel

### Consignes spécifiques pour OpenCode
- Toujours utiliser `decimal:8,3` ou `decimal:12,4` pour les notes/coefficients (jamais float)
- Toujours inclure `ecole_id` dans les migrations métier
- Toujours appliquer `EcoleScope` via trait `BelongsToEcole`
- Toujours utiliser `DB::transaction()` pour les opérations critiques
- Toujours commenter le code en français pour un développeur junior
- Toujours préférer les CHECK constraints SQL pour les enums (plus portable que enum natif PostgreSQL dans Laravel)
- Toujours valider avec des CHECK constraints SQL en plus de la validation PHP
- Les tables immuables (`executions_calculs`, `resultats_matieres`, `resultats_eleves`, `ligne_bulletins`) n'ont pas de `updated_at`. Gérer `created_at` manuellement ou désactiver timestamps.

---

> **Document généré le 25 Août 2026**  
> **Version : 2.0 Final (Scellé)**  
> **Statut : ✅ APPROUVÉ & SCELLÉ — Prêt pour développement**  
> **À consulter systématiquement avant chaque génération de code**
