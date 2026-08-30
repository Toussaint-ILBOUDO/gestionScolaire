<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Exécuter les seeders de l'application.
     *
     * Ordre : d'abord les écoles, puis les utilisateurs (qui dépendent des écoles).
     */
    public function run(): void
    {
        $this->call([
            EcoleSeeder::class,
            UserSeeder::class,
        ]);
    }
}
