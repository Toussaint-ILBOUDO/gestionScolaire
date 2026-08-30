<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulletins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained('inscriptions')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('execution_calcul_id')->constrained('executions_calculs')->cascadeOnDelete();
            $table->integer('numero_version')->default(1);
            $table->boolean('est_version_active')->default(true);
            $table->string('statut');
            $table->boolean('est_verrouille')->default(false);
            $table->string('nom_eleve_snapshot');
            $table->string('prenom_eleve_snapshot');
            $table->string('matricule_eleve_snapshot');
            $table->string('nom_classe_snapshot');
            $table->string('nom_niveau_snapshot');
            $table->string('annee_scolaire_snapshot');
            $table->string('conduite')->nullable();
            $table->text('appreciation_conseil')->nullable();
            $table->string('decision_conseil')->nullable();
            $table->string('avertissement_pour')->nullable();
            $table->string('blame_pour')->nullable();
            $table->text('autres_observations')->nullable();
            $table->unsignedBigInteger('certifie_par_user_id')->nullable();
            $table->date('date_certification')->nullable();
            $table->timestamps();

            $table->foreign('certifie_par_user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->unique(['inscription_id', 'periode_scolaire_id', 'numero_version']);
        });

        DB::statement('ALTER TABLE bulletins ADD CONSTRAINT bulletins_numero_version_check CHECK (numero_version > 0)');
        DB::statement('ALTER TABLE bulletins ADD CONSTRAINT bulletins_statut_check CHECK (statut IN (\'BROUILLON\', \'CALCULE\', \'VERIFIE\', \'CERTIFIE\'))');
        DB::statement('CREATE UNIQUE INDEX bulletins_inscription_periode_active_unique ON bulletins (inscription_id, periode_scolaire_id) WHERE est_version_active = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX bulletins_inscription_periode_active_unique');
        Schema::dropIfExists('bulletins');
    }
};
