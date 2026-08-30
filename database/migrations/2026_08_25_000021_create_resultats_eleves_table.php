<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultats_eleves', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('execution_calcul_id')->constrained('executions_calculs')->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_points', 12, 4);
            $table->decimal('total_coefficients', 12, 4);
            $table->decimal('moyenne_generale_brute', 8, 3);
            $table->decimal('penalite_absence', 8, 3)->default(0);
            $table->decimal('moyenne_generale_finale', 8, 3);
            $table->integer('rang')->nullable();
            $table->string('mention_academique')->nullable();
            $table->boolean('est_classable')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['execution_calcul_id', 'inscription_id']);
        });

        DB::statement('ALTER TABLE resultats_eleves ADD CONSTRAINT resultats_eleves_total_coefficients_check CHECK (total_coefficients > 0)');
        DB::statement('ALTER TABLE resultats_eleves ADD CONSTRAINT resultats_eleves_mention_academique_check CHECK (mention_academique IS NULL OR mention_academique IN (\'EXCELLENT\', \'TRES_BIEN\', \'BIEN\', \'ASSEZ_BIEN\', \'PASSABLE\', \'INSUFFISANT\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('resultats_eleves');
    }
};
