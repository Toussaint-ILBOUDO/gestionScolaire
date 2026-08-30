<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained()->cascadeOnDelete();
            $table->date('date_inscription');
            $table->string('statut_inscription');
            $table->string('numero_matricule_local');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE inscriptions ADD CONSTRAINT inscriptions_statut_inscription_check CHECK (statut_inscription IN (\'ACTIF\', \'ABANDON\', \'EXCLU\', \'TRANSFERE\'))');
        DB::statement('CREATE UNIQUE INDEX inscriptions_ecole_annee_eleve_unique ON inscriptions (ecole_id, annee_scolaire_id, eleve_id) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX inscriptions_ecole_annee_matricule_unique ON inscriptions (ecole_id, annee_scolaire_id, numero_matricule_local) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX inscriptions_ecole_annee_eleve_unique');
        DB::statement('DROP INDEX inscriptions_ecole_annee_matricule_unique');
        Schema::dropIfExists('inscriptions');
    }
};
