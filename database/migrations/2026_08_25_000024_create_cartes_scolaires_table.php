<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartes_scolaires', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inscription_id')->constrained()->cascadeOnDelete();
            $table->string('numero_carte');
            $table->string('type_demande');
            $table->string('statut_impression');
            $table->timestamps();

            $table->unique(['ecole_id', 'numero_carte']);
        });

        DB::statement('ALTER TABLE cartes_scolaires ADD CONSTRAINT cartes_scolaires_type_demande_check CHECK (type_demande IN (\'INITIALE\', \'DUPLICATA\', \'RENOUVELLEMENT\'))');
        DB::statement('ALTER TABLE cartes_scolaires ADD CONSTRAINT cartes_scolaires_statut_impression_check CHECK (statut_impression IN (\'NON_IMPRIMEE\', \'IMPRIMEE\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('cartes_scolaires');
    }
};
