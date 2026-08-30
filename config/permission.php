<?php

/**
 * Configuration du package spatie/laravel-permission.
 *
 * Ce fichier définit les paramètres pour la gestion des rôles et permissions.
 * Utilise les tables par défaut du package pour stocker les rôles et permissions.
 *
 * @see https://spatie.be/docs/laravel-permission/v6/installation
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Modèles
    |--------------------------------------------------------------------------
    |
    | Les modèles utilisés pour représenter les rôles et permissions.
    |
    */

    'models' => [

        /*
        |-----------------------------------------------------------------------
        | Modèle de rôle
        |-----------------------------------------------------------------------
        */
        'role' => Spatie\Permission\Models\Role::class,

        /*
        |-----------------------------------------------------------------------
        | Modèle de permission
        |-----------------------------------------------------------------------
        */
        'permission' => Spatie\Permission\Models\Permission::class,

    ],

    /*
    |--------------------------------------------------------------------------
    | Noms des tables de la base de données
    |--------------------------------------------------------------------------
    |
    | Les noms des tables utilisées pour stocker les rôles et permissions.
    | Ces valeurs correspondent aux migrations par défaut de spatie/laravel-permission.
    |
    */

    'table_names' => [

        /*
        |-----------------------------------------------------------------------
        | Table des rôles
        |-----------------------------------------------------------------------
        */
        'roles' => 'roles',

        /*
        |-----------------------------------------------------------------------
        | Table des permissions
        |-----------------------------------------------------------------------
        */
        'permissions' => 'permissions',

        /*
        |-----------------------------------------------------------------------
        | Table pivot : modèles → rôles
        |-----------------------------------------------------------------------
        */
        'model_has_roles' => 'model_has_roles',

        /*
        |-----------------------------------------------------------------------
        | Table pivot : modèles → permissions
        |-----------------------------------------------------------------------
        */
        'model_has_permissions' => 'model_has_permissions',

        /*
        |-----------------------------------------------------------------------
        | Table pivot : rôles → permissions
        |-----------------------------------------------------------------------
        */
        'role_has_permissions' => 'role_has_permissions',

    ],

    /*
    |--------------------------------------------------------------------------
    | Colonnes de la table des utilisateurs
    |--------------------------------------------------------------------------
    |
    | Les colonnes utilisées pour lier les rôles et permissions aux utilisateurs.
    |
    */

    'column_names' => [

        /*
        |-----------------------------------------------------------------------
        | Clé du modèle (utilisateur)
        |-----------------------------------------------------------------------
        */
        'model_type' => 'model_type',

        /*
        |-----------------------------------------------------------------------
        | Identifiant du modèle
        |-----------------------------------------------------------------------
        */
        'model_key' => 'model_id',

        /*
        |-----------------------------------------------------------------------
        | Clé de la table des rôles
        |-----------------------------------------------------------------------
        */
        'role_key' => 'role_id',

        /*
        |-----------------------------------------------------------------------
        | Clé de la table des permissions
        |-----------------------------------------------------------------------
        */
        'permission_key' => 'permission_id',

        /*
        |-----------------------------------------------------------------------
        | Colonne école pour l'isolation multi-tenants
        |-----------------------------------------------------------------------
        | Permet de filtrer les rôles/permissions par école.
        */
        'team_foreign_key' => 'ecole_id',

    ],

    /*
    |--------------------------------------------------------------------------
    | Activation de l'isolation multi-tenants (teams)
    |--------------------------------------------------------------------------
    |
    | Active l'isolation des rôles/permissions par école.
    | Lorsque activé, chaque rôle/permission est lié à une école spécifique.
    |
    */

    'teams' => true,

    /*
    |--------------------------------------------------------------------------
    | Vérification du cache des rôles et permissions
    |--------------------------------------------------------------------------
    |
    | Par défaut, les rôles et permissions sont mis en cache pour réduire
    | le nombre de requêtes à la base de données.
    |
    */

    'cache_enabled' => true,

    /*
    |--------------------------------------------------------------------------
    | Durée du cache (en secondes)
    |--------------------------------------------------------------------------
    */
    'cache_expiration_time' => 60 * 60, // 1 heure

    /*
    |--------------------------------------------------------------------------
    | Enregistrer les permissions dans le fichier d'autorisation
    |--------------------------------------------------------------------------
    |
    | Si cette option est activée, les permissions seront enregistrées
    | automatiquement dans le fichier de routes.
    */
    'register_permission_check_method' => true,

];
