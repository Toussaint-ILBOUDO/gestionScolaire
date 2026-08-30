<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('niveaux', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('libelle');
            $table->string('cycle');
            $table->integer('ordre_niveau');
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE niveaux ADD CONSTRAINT niveaux_cycle_check CHECK (cycle IN (\'COLLEGE\', \'LYCEE\'))');
        DB::statement('CREATE UNIQUE INDEX niveaux_ecole_libelle_unique ON niveaux (ecole_id, libelle) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX niveaux_ecole_libelle_unique');
        Schema::dropIfExists('niveaux');
    }
};
