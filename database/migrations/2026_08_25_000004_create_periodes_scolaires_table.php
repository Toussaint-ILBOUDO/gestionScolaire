<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodes_scolaires', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained()->cascadeOnDelete();
            $table->string('libelle');
            $table->integer('numero_ordre');
            $table->date('date_debut')->nullable(false);
            $table->date('date_fin')->nullable(false);
            $table->boolean('est_cloturee')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE periodes_scolaires ADD CONSTRAINT periodes_scolaires_date_fin_check CHECK (date_fin > date_debut)');
        DB::statement('CREATE UNIQUE INDEX periodes_scolaires_ecole_annee_ordre_unique ON periodes_scolaires (ecole_id, annee_scolaire_id, numero_ordre) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX periodes_scolaires_ecole_annee_ordre_unique');
        Schema::dropIfExists('periodes_scolaires');
    }
};
