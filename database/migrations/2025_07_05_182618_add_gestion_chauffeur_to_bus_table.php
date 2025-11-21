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
        Schema::table('bus', function (Blueprint $table) {
            $table->unsignedBigInteger('idChauffeur')->nullable();
            $table->string('statut')->default('disponible'); // disponible, en_service, maintenance
            $table->string('type_bus')->default('urbain'); // urbain, interurbain, minibus
            $table->string('marque')->nullable();
            $table->string('modele')->nullable();
            $table->integer('annee_fabrication')->nullable();
            $table->string('couleur')->nullable();
            
            $table->foreign('idChauffeur')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::table('bus', function (Blueprint $table) {
            $table->dropForeign(['idChauffeur']);
            $table->dropColumn(['idChauffeur', 'statut', 'type_bus', 'marque', 'modele', 'annee_fabrication', 'couleur']);
        });
    }
};
