<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\EcoleContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware qui initialise le contexte de l'école courante au début de chaque requête.
 *
 * - Pour un admin-ecole validé : fixe EcoleContext ET le team Spatie Permission
 *   (team_foreign_key = ecole_id) afin que rôles/permissions soient cohérents.
 * - Pour un super-admin (ecole_id null) : contexte null, filtres désactivés.
 * - Pour tout autre état (utilisateur école sans ecole_id, ou sans rôle valide) :
 *   refus 403. Ces états sont interdits et ne doivent pas rendre l'isolation
 *   inopérante.
 */
class SetEcoleContext
{
    /**
     * Traite la requête entrante.
     *
     * @param  Request  $request  La requête HTTP entrante
     * @param  Closure(Request): Response  $next  Le prochain middleware ou contrôleur
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $registrar = app(PermissionRegistrar::class);

        if ($user->isSuperAdmin()) {
            // Accès global : aucun contexte, aucun filtrage.
            EcoleContext::clear();
            $registrar->setPermissionsTeamId(null);

            return $next($request);
        }

        if (! $user->isAdminEcole()) {
            // État invalide ou utilisateur sans rôle : on refuse.
            abort(403, 'Compte invalide : aucune école ou aucun rôle valide.');
        }

        $this->assureEcoleExiste($user);

        EcoleContext::set((int) $user->ecole_id);
        $registrar->setPermissionsTeamId((int) $user->ecole_id);

        return $next($request);
    }

    /**
     * Vérifie que l'école rattachée existe toujours.
     */
    private function assureEcoleExiste(User $user): void
    {
        if ($user->ecole()->exists()) {
            return;
        }

        $user->update(['ecole_id' => null]);
        abort(403, 'Compte invalide : votre école est introuvable.');
    }
}