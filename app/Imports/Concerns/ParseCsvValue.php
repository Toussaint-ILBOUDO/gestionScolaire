<?php

namespace App\Imports\Concerns;

use Carbon\Carbon;

/**
 * Petits utilitaires de parsing partagés par les imports CSV
 * (dates JJ/MM/AAAA, décimales avec virgule, notes 0-20 pas de 0,25).
 */
trait ParseCsvValue
{
    /**
     * Parse une date JJ/MM/AAAA (ou AAAA-MM-JJ) et renvoie Y-m-d.
     *
     * @throws \InvalidArgumentException si le format est invalide ou la date incohérente
     */
    protected function parserDate(string $date): string
    {
        $date = trim($date);

        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
            $parsee = Carbon::createFromFormat('d/m/Y', $date);

            // Carbon déborde silencieusement (31/11 → 01/12) : vérification de cohérence.
            if ($parsee->format('d/m/Y') !== $date) {
                throw new \InvalidArgumentException("Date invalide : '{$date}'.");
            }

            return $parsee->format('Y-m-d');
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        throw new \InvalidArgumentException("Format de date invalide : '{$date}'. Utilisez JJ/MM/AAAA.");
    }

    /**
     * Normalise une chaîne décimale (virgule ou point) en float, ou null.
     */
    protected function normaliserDecimale(mixed $brut): ?float
    {
        $texte = str_replace(',', '.', trim((string) $brut));

        if (! is_numeric($texte)) {
            return null;
        }

        return (float) $texte;
    }

    /**
     * Valide une note : numérique, 0-20, multiple de 0,25.
     * Renvoie la valeur, ou null si cellule vide.
     *
     * @throws \InvalidArgumentException si la note est invalide
     */
    protected function validerNote(mixed $brut): ?float
    {
        $texte = trim((string) $brut);

        if ($texte === '') {
            return null;
        }

        $valeur = $this->normaliserDecimale($texte);

        if ($valeur === null || $valeur < 0 || $valeur > 20) {
            throw new \InvalidArgumentException("Note invalide '{$texte}' : hors bornes 0-20.");
        }

        if ((int) round($valeur * 100) % 25 !== 0) {
            throw new \InvalidArgumentException("Note invalide '{$texte}' : le pas doit être de 0,25.");
        }

        return $valeur;
    }
}