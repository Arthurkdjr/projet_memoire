<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exécuter les migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telephone')->nullable()->after('role');
            $table->text('adresse')->nullable()->after('telephone');
            $table->date('date_naissance')->nullable()->after('adresse');
            $table->enum('genre', ['M', 'F'])->nullable()->after('date_naissance');
            $table->string('photo_profil')->nullable()->after('genre');
            $table->boolean('actif')->default(true)->after('photo_profil');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['telephone', 'adresse', 'date_naissance', 'genre', 'photo_profil', 'actif']);
        });
    }
};
