<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absences', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periode_scolaire_id')->constrained('periodes_scolaires')->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->decimal('nombre_heures', 8, 2);
            $table->boolean('est_justifiee')->default(false);
            $table->date('date_absence');
            $table->text('motif')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE absences ADD CONSTRAINT absences_nombre_heures_check CHECK (nombre_heures > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
