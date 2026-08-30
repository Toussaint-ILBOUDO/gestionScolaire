<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imports', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('nom_fichier');
            $table->string('statut');
            $table->integer('total_lignes');
            $table->integer('lignes_ok');
            $table->integer('lignes_ko');
            $table->text('message_erreur')->nullable();
            $table->foreignId('importe_par_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE imports ADD CONSTRAINT imports_type_check CHECK (type IN (\'ELEVES\', \'NOTES\', \'ABSENCES\'))');
        DB::statement('ALTER TABLE imports ADD CONSTRAINT imports_statut_check CHECK (statut IN (\'TELECHARGE\', \'EN_COURS\', \'ANOMALIE\', \'VALIDE\', \'TERMINE\', \'ECHEC\'))');
        DB::statement('ALTER TABLE imports ADD CONSTRAINT imports_total_lignes_check CHECK (total_lignes >= 0)');
        DB::statement('ALTER TABLE imports ADD CONSTRAINT imports_lignes_ok_check CHECK (lignes_ok >= 0)');
        DB::statement('ALTER TABLE imports ADD CONSTRAINT imports_lignes_ko_check CHECK (lignes_ko >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('imports');
    }
};
