<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultats_matieres', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('execution_calcul_id')->constrained('executions_calculs')->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matiere_classe_id')->constrained()->cascadeOnDelete();
            $table->decimal('moyenne_interro_devoir', 8, 3)->nullable();
            $table->decimal('note_composition', 8, 3)->nullable();
            $table->decimal('moyenne_matiere', 8, 3);
            $table->decimal('coefficient_applique', 8, 3);
            $table->integer('rang_matiere')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['execution_calcul_id', 'inscription_id', 'matiere_classe_id']);
        });

        DB::statement('ALTER TABLE resultats_matieres ADD CONSTRAINT resultats_matieres_coefficient_applique_check CHECK (coefficient_applique > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('resultats_matieres');
    }
};
