<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annee_scolaires', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('libelle');
            $table->date('date_debut')->nullable(false);
            $table->date('date_fin')->nullable(false);
            $table->boolean('est_active')->default(false);
            $table->boolean('est_verrouillee')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('ALTER TABLE annee_scolaires ADD CONSTRAINT annee_scolaires_date_fin_check CHECK (date_fin > date_debut)');
        DB::statement('CREATE UNIQUE INDEX annee_scolaires_ecole_active_unique ON annee_scolaires (ecole_id) WHERE est_active = true AND deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX annee_scolaires_ecole_active_unique');
        Schema::dropIfExists('annee_scolaires');
    }
};
