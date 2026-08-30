<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enseignants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('matricule_enseignant');
            $table->string('nom');
            $table->string('prenom');
            $table->string('specialite_principale')->nullable();
            $table->string('statut_professionnel');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE enseignants ADD CONSTRAINT enseignants_statut_professionnel_check CHECK (statut_professionnel IN (\'TITULAIRE\', \'VACATAIRE\', \'STAGIAIRE\'))');
        DB::statement('CREATE UNIQUE INDEX enseignants_ecole_matricule_unique ON enseignants (ecole_id, matricule_enseignant) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX enseignants_ecole_matricule_unique');
        Schema::dropIfExists('enseignants');
    }
};
