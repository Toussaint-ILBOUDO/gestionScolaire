<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        \App\Services\EcoleContext::clear();

        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId(null);

        $roleSuperAdmin = Role::firstOrCreate(
            ['name' => 'super-admin'],
            ['guard_name' => 'web']
        );

        // Créer l'utilisateur super-administrateur
        User::firstOrCreate(
            ['email' => 'admin@gestscolaire.bf'],
            [
                'ecole_id' => null,
                'nom' => 'Admin',
                'prenom' => 'Super',
                'email_verified_at' => now(),
                'password' => Hash::make('Password123!'),
                'statut' => true,
            ]
        )->assignRole($roleSuperAdmin);
    }
}
