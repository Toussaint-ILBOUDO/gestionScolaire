<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_classe_id')->constrained('matiere_classes')->cascadeOnDelete();
            $table->string('type_evaluation');
            $table->string('titre')->nullable();
            $table->decimal('note_maximale', 8, 3)->default(20);
            $table->date('date_evaluation');
            $table->string('statut_evaluation');
            $table->foreignId('cree_par_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE evaluations ADD CONSTRAINT evaluations_type_evaluation_check CHECK (type_evaluation IN (\'DEVOIR_1\', \'DEVOIR_2\', \'COMPOSITION\'))');
        DB::statement('ALTER TABLE evaluations ADD CONSTRAINT evaluations_note_maximale_check CHECK (note_maximale > 0)');
        DB::statement('ALTER TABLE evaluations ADD CONSTRAINT evaluations_statut_evaluation_check CHECK (statut_evaluation IN (\'BROUILLON\', \'OUVERTE\', \'FERMEE\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
