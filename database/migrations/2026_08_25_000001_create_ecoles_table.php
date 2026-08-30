<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecoles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code_ecole')->unique();
            $table->string('nom_officiel');
            $table->string('sigle');
            $table->string('devise')->nullable();
            $table->string('adresse_physique');
            $table->string('telephone_principal');
            $table->string('email_contact');
            $table->unsignedBigInteger('logo_fichier_id')->nullable();
            $table->unsignedBigInteger('entete_bulletin_fichier_id')->nullable();
            $table->boolean('statut')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecoles');
    }
};
