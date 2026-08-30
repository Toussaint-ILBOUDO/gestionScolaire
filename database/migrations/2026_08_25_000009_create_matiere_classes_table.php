<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matiere_classes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained()->cascadeOnDelete();
            $table->decimal('coefficient', 8, 3);
            $table->decimal('volume_horaire', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['ecole_id', 'annee_scolaire_id', 'classe_id', 'matiere_id']);
        });

        DB::statement('ALTER TABLE matiere_classes ADD CONSTRAINT matiere_classes_coefficient_check CHECK (coefficient > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('matiere_classes');
    }
};
