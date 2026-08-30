<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('ecole_id')->nullable()->after('id');
            $table->string('nom')->after('ecole_id');
            $table->string('prenom')->after('nom');
            $table->boolean('statut')->default(true)->after('prenom');
            $table->softDeletes();
            $table->dropColumn('name');
        });

        DB::statement('CREATE UNIQUE INDEX users_email_unique_partial ON users (LOWER(email)) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX users_email_unique_partial');

        Schema::table('users', function (Blueprint $table) {
            $table->string('name');
            $table->dropColumn(['ecole_id', 'nom', 'prenom', 'statut']);
            $table->dropSoftDeletes();
        });
    }
};
