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
        Schema::create('horaires', function (Blueprint $table) {
            $table->id('idHoraire');
            $table->unsignedBigInteger('idTrajet');
            $table->time('heure_depart');
            $table->time('heure_arrivee_prevue');
            $table->string('jours_semaine'); // lundi,mardi,mercredi,jeudi,vendredi,samedi,dimanche
            $table->boolean('actif')->default(true);
            $table->string('type_horaire')->default('regulier'); // regulier, special, fete
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->timestamps();

            $table->foreign('idTrajet')->references('idTrajet')->on('trajets')->onDelete('cascade');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horaires');
    }
};
