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
        Schema::create('tarifs', function (Blueprint $table) {
            $table->id('idTarif');
            $table->unsignedBigInteger('idZoneDepart');
            $table->unsignedBigInteger('idZoneArrivee')->nullable(); // Nullable pour destinations externes
            $table->decimal('prix_base', 8, 2);
            $table->decimal('prix_heure_pointe', 8, 2)->nullable();
            $table->decimal('prix_nuit', 8, 2)->nullable();
            $table->decimal('prix_weekend', 8, 2)->nullable();
            $table->string('devise')->default('XAF');
            $table->boolean('actif')->default(true);
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->timestamps();

            $table->foreign('idZoneDepart')->references('idZone')->on('zones')->onDelete('cascade');
            $table->foreign('idZoneArrivee')->references('idZone')->on('zones')->onDelete('cascade');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarifs');
    }
};
