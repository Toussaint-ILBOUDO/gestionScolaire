<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('executions_calculs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained()->cascadeOnDelete();
            $table->decimal('coef_devoir_snapshot', 8, 3);
            $table->decimal('coef_composition_snapshot', 8, 3);
            $table->decimal('valeur_point_absence_snapshot', 8, 3);
            $table->string('empreinte_sha256', 64);
            $table->string('statut');
            $table->boolean('est_canonique')->default(false);
            $table->foreignId('execute_par_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        DB::statement('ALTER TABLE executions_calculs ADD CONSTRAINT executions_calculs_statut_check CHECK (statut IN (\'EN_COURS\', \'SUCCES\', \'ECHEC\'))');
        DB::statement('CREATE UNIQUE INDEX executions_calculs_ecole_annee_periode_classe_canonique_unique ON executions_calculs (ecole_id, annee_scolaire_id, periode_scolaire_id, classe_id) WHERE est_canonique = true');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX executions_calculs_ecole_annee_periode_classe_canonique_unique');
        Schema::dropIfExists('executions_calculs');
    }
};
