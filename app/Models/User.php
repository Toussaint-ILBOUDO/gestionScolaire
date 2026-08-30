<?php

namespace App\Models;

use App\Traits\BelongsToEcole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

/**
 * Modèle représentant un utilisateur du système.
 *
 * Un utilisateur peut être associé à une école (ecole_id nullable).
 * Les super-administrateurs ont ecole_id = null et ne sont pas
 * filtrés par le scope EcoleScope.
 *
 * Deux rôles logiques sont supportés :
 *  - super-admin  : accès global, ecole_id doit être NULL ;
 *  - admin-ecole  : accès limité à une seule école, ecole_id obligatoire.
 */
class User extends Authenticatable implements FilamentUser, HasName
{
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super-admin';

    public const ROLE_ADMIN_ECOLE = 'admin-ecole';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN_ECOLE,
    ];

    /**
     * Les attributs modifiables en masse.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ecole_id',
        'nom',
        'prenom',
        'email',
        'password',
        'statut',
    ];

    /**
     * Les attributs cachés lors de la sérialisation.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Les attributs doivent être typés via des casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'statut' => 'boolean',
        ];
    }

    /**
     * Vérifie si l'utilisateur possède un rôle, indépendamment du contexte
     * d'équipe courant de Spatie Permission.
     *
     * Nécessaire car la relation `roles()` de Spatie est filtrée par le
     * team_id courant (ecole_id) : une simple `hasRole()` échouerait hors
     * du bon contexte, notamment pendant le login ou les middlewares.
     */
    public function hasRoleInAnyTeam(string $role): bool
    {
        return DB::table(config('permission.table_names.model_has_roles'))
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', static::class)
            ->where('model_has_roles.model_id', $this->getKey())
            ->where('roles.name', $role)
            ->exists();
    }

    /**
     * Est-ce un super-administrateur (accès global) ?
     *
     * Un super-admin est un utilisateur sans école rattachée, portant le rôle
     * super-admin. L'état inverse (ecole_id non nul) est considéré invalide.
     */
    public function isSuperAdmin(): bool
    {
        return $this->ecole_id === null
            && $this->hasRoleInAnyTeam(self::ROLE_SUPER_ADMIN);
    }

    /**
     * Est-ce un administrateur d'école (accès limité à son école) ?
     *
     * Un admin-ecole est rattaché à une école et porte le rôle admin-ecole.
     * L'état invalide (admin-ecole sans école) est rejeté par la fonction.
     */
    public function isAdminEcole(): bool
    {
        return $this->ecole_id !== null
            && $this->hasRoleInAnyTeam(self::ROLE_ADMIN_ECOLE);
    }

    /**
     * Nom du rôle logique porté par l'utilisateur, ou null si l'état est invalide.
     */
    public function roleName(): ?string
    {
        if ($this->isSuperAdmin()) {
            return self::ROLE_SUPER_ADMIN;
        }

        if ($this->isAdminEcole()) {
            return self::ROLE_ADMIN_ECOLE;
        }

        return null;
    }

    /**
     * Nom affiché par Filament dans le menu utilisateur.
     */
    public function getFilamentName(): string
    {
        $nom = trim(($this->prenom ?? '') . ' ' . ($this->nom ?? ''));

        return $nom !== '' ? $nom : ($this->email ?? '');
    }

    /**
     * Relation : cet utilisateur appartient à une école (nullable).
     * Les super-administrateurs n'ont pas d'école associée.
     *
     * @return BelongsTo<Ecole, static>
     */
    public function ecole(): BelongsTo
    {
        return $this->belongsTo(Ecole::class);
    }

    /**
     * Accès au panneau d'administration.
     *
     * Uniquement les comptes actifs portant un rôle cohérent
     * (super-admin ou admin-ecole).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->statut !== true) {
            return false;
        }

        return $this->isSuperAdmin() || $this->isAdminEcole();
    }
}
