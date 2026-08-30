<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichiers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('ecole_id')->constrained()->cascadeOnDelete();
            $table->string('nom_original');
            $table->string('nom_stockage');
            $table->string('chemin_relatif');
            $table->string('mime_type');
            $table->bigInteger('taille_octets');
            $table->string('hash_sha256', 64);
            $table->foreignId('cree_par_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ecole_id', 'hash_sha256']);
        });

        DB::statement('ALTER TABLE fichiers ADD CONSTRAINT fichiers_taille_octets_check CHECK (taille_octets > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('fichiers');
    }
};
