<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id('idReservation');
            $table->unsignedBigInteger('idVoyageur');
            $table->unsignedBigInteger('idTrajet');
            $table->date('dateReservation');
            $table->integer('nombrePlaces');
            $table->string('statut')->default('en_attente'); // en_attente, payee, annulee, etc.
            $table->string('code')->unique()->nullable(); // code de réservation/ticket
            $table->timestamps();

            $table->foreign('idVoyageur')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('idTrajet')->references('idTrajet')->on('trajets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
