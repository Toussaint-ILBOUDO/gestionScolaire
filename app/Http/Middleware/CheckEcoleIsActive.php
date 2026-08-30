<?php

namespace App\Http\Middleware;

use App\Services\EcoleContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware qui vérifie que l'école courante est active.
 *
 * Vérifie que l'attribut statut de l'école vaut true.
 * Si l'école est inactive ou introuvable, redirige vers une page d'erreur.
 *
 * À placer après le middleware SetEcoleContext dans la chaîne de middleware.
 */
class CheckEcoleIsActive
{
    /**
     * Traite la requête entrante.
     *
     * @param  Request  $request  La requête HTTP entrante
     * @param  Closure(Request): Response  $next  Le prochain middleware ou contrôleur
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ecoleId = EcoleContext::get();

        // Les super-administrateurs sans école ne sont pas soumis à cette vérification
        if ($ecoleId === null) {
            return $next($request);
        }

        // Charger l'école et vérifier son statut
        $ecole = \App\Models\Ecole::withoutGlobalScopes()->find($ecoleId);

        if ($ecole === null || $ecole->statut !== true) {
            return Redirect::route('ecole.inactive')
                ->with('error', "L'école n'est pas active ou n'existe pas.");
        }

        return $next($request);
    }
}
