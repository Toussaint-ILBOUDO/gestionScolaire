<?php

namespace App\Services;

/**
 * Service singleton qui stocke l'identifiant de l'école courante.
 *
 * Utilisé pour isoler les données de chaque école dans un contexte SaaS multi-tenants.
 * À appeler au début de chaque requête via le middleware SetEcoleContext.
 */
class EcoleContext
{
    /** @var int|null Identifiant de l'école courante */
    private static ?int $ecoleId = null;

    /**
     * Définit l'identifiant de l'école courante.
     *
     * @param  int  $ecoleId  L'identifiant de l'école à appliquer sur les requêtes
     */
    public static function set(int $ecoleId): void
    {
        static::$ecoleId = $ecoleId;
    }

    /**
     * Récupère l'identifiant de l'école courante.
     *
     * @return int|null L'identifiant de l'école, ou null si aucun contexte n'est défini
     */
    public static function get(): ?int
    {
        return static::$ecoleId;
    }

    /**
     * Efface le contexte de l'école courante.
     *
     * Utile après une déconnexion ou lors de tests unitaires.
     */
    public static function clear(): void
    {
        static::$ecoleId = null;
    }
}
