<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matieres', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_matiere_id')->constrained()->cascadeOnDelete();
            $table->string('code_matiere');
            $table->string('libelle_court');
            $table->string('libelle_long');
            $table->string('type_matiere');
            $table->unsignedBigInteger('matiere_parent_id')->nullable();
            $table->decimal('coefficient_intrinseque', 8, 3)->nullable();
            $table->integer('ordre_affichage');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('matiere_parent_id')->references('id')->on('matieres')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE matieres ADD CONSTRAINT matieres_type_matiere_check CHECK (type_matiere IN (\'SIMPLE\', \'COMPOSITE\'))');
        DB::statement('ALTER TABLE matieres ADD CONSTRAINT matieres_composite_coef_null_check CHECK (type_matiere != \'COMPOSITE\' OR coefficient_intrinseque IS NULL)');
        DB::statement('ALTER TABLE matieres ADD CONSTRAINT matieres_simple_parent_coef_check CHECK (type_matiere != \'SIMPLE\' OR matiere_parent_id IS NULL OR coefficient_intrinseque > 0)');
        DB::statement('ALTER TABLE matieres ADD CONSTRAINT matieres_simple_no_parent_coef_null_check CHECK (type_matiere != \'SIMPLE\' OR matiere_parent_id IS NOT NULL OR coefficient_intrinseque IS NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('matieres');
    }
};
