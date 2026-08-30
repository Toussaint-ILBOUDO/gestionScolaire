<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->decimal('valeur_note', 8, 3)->nullable();
            $table->string('statut_presence');
            $table->text('appreciation')->nullable();
            $table->foreignId('saisi_par_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['evaluation_id', 'inscription_id']);
        });

        DB::statement('ALTER TABLE notes ADD CONSTRAINT notes_statut_presence_check CHECK (statut_presence IN (\'PRESENT\', \'DISPENSE\'))');
        DB::statement('ALTER TABLE notes ADD CONSTRAINT notes_valeur_check CHECK ((statut_presence = \'PRESENT\' AND valeur_note IS NOT NULL AND valeur_note >= 0 AND valeur_note <= 20) OR (statut_presence = \'DISPENSE\' AND valeur_note IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
