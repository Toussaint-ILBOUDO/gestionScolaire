<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ligne_bulletins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bulletin_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_matiere_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('enseignant_id')->nullable();
            $table->string('nom_matiere_snapshot');
            $table->string('nom_section_snapshot');
            $table->string('nom_enseignant_snapshot')->nullable();
            $table->decimal('coefficient_snapshot', 8, 3);
            $table->decimal('moyenne_interro_devoir_snapshot', 8, 3)->nullable();
            $table->decimal('note_composition_snapshot', 8, 3)->nullable();
            $table->decimal('moyenne_matiere_snapshot', 8, 3);
            $table->integer('rang_matiere_snapshot')->nullable();
            $table->integer('ordre_affichage');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('enseignant_id')->references('id')->on('enseignants')->cascadeOnDelete();

            $table->unique(['bulletin_id', 'matiere_id']);
            $table->unique(['bulletin_id', 'ordre_affichage']);
        });

        DB::statement('ALTER TABLE ligne_bulletins ADD CONSTRAINT ligne_bulletins_coefficient_snapshot_check CHECK (coefficient_snapshot > 0)');
        DB::statement('ALTER TABLE ligne_bulletins ADD CONSTRAINT ligne_bulletins_ordre_affichage_check CHECK (ordre_affichage > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_bulletins');
    }
};
