<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configurations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('annee_scolaire_id')->nullable();
            $table->string('cle');
            $table->text('valeur');
            $table->string('type_valeur');
            $table->timestamps();

            $table->foreign('annee_scolaire_id')->references('id')->on('annee_scolaires')->cascadeOnDelete();
        });

        DB::statement('ALTER TABLE configurations ADD CONSTRAINT configurations_type_valeur_check CHECK (type_valeur IN (\'STRING\', \'INTEGER\', \'FLOAT\', \'BOOLEAN\', \'JSON\'))');
        DB::statement('CREATE UNIQUE INDEX configurations_ecole_cle_global_unique ON configurations (ecole_id, cle) WHERE annee_scolaire_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX configurations_ecole_annee_cle_unique ON configurations (ecole_id, annee_scolaire_id, cle) WHERE annee_scolaire_id IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX configurations_ecole_cle_global_unique');
        DB::statement('DROP INDEX configurations_ecole_annee_cle_unique');
        Schema::dropIfExists('configurations');
    }
};
