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
        Schema::create('bagages', function (Blueprint $table) {
            $table->id('idBagage');
            $table->unsignedBigInteger('idReservation');
            $table->string('description');
            $table->decimal('poids', 5, 2)->nullable(); // en kg
            $table->string('dimensions')->nullable(); // L x l x H
            $table->string('type_bagage')->default('valise'); // valise, sac, carton, colis
            $table->decimal('tarif_supplement', 8, 2)->default(0);
            $table->string('statut')->default('enregistre'); // enregistre, charge, decharge, livre
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('idReservation')->references('idReservation')->on('reservations')->onDelete('cascade');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bagages');
    }
};
