<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnes_a_contacter', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->string('prenom');
            $table->string('relation');
            $table->string('telephone_principal');
            $table->string('telephone_secondaire')->nullable();
            $table->string('email')->nullable();
            $table->string('profession')->nullable();
            $table->text('adresse')->nullable();
            $table->boolean('est_representant_legal')->default(false);
            $table->boolean('est_contact_urgence')->default(false);
            $table->integer('ordre_priorite');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE personnes_a_contacter ADD CONSTRAINT personnes_a_contacter_relation_check CHECK (relation IN (\'PERE\', \'MERE\', \'TUTEUR\', \'AUTRE\'))');
        DB::statement('ALTER TABLE personnes_a_contacter ADD CONSTRAINT personnes_a_contacter_ordre_priorite_check CHECK (ordre_priorite > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('personnes_a_contacter');
    }
};
