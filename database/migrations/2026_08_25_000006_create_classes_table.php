<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('niveau_id')->constrained('niveaux')->cascadeOnDelete();
            $table->string('nom_classe');
            $table->integer('capacite_max');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE classes ADD CONSTRAINT classes_capacite_max_check CHECK (capacite_max > 0)');
        DB::statement('CREATE UNIQUE INDEX classes_ecole_annee_nom_unique ON classes (ecole_id, annee_scolaire_id, nom_classe) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX classes_ecole_annee_nom_unique');
        Schema::dropIfExists('classes');
    }
};
