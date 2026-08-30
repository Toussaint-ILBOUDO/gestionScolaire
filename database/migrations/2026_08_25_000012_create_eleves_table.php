<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eleves', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->string('prenom');
            $table->date('date_naissance')->nullable(false);
            $table->string('lieu_naissance');
            $table->string('sexe');
            $table->string('nationalite');
            $table->text('adresse_residence')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ecole_id', 'nom', 'prenom']);
        });

        DB::statement('ALTER TABLE eleves ADD CONSTRAINT eleves_date_naissance_check CHECK (date_naissance <= CURRENT_DATE)');
        DB::statement('ALTER TABLE eleves ADD CONSTRAINT eleves_sexe_check CHECK (sexe IN (\'M\', \'F\'))');
    }

    public function down(): void
    {
        Schema::dropIfExists('eleves');
    }
};
