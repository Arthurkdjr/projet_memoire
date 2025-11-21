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
        Schema::create('trajets', function (Blueprint $table) {
            $table->id('idTrajet');
            $table->string('villeDepart');
            $table->string('villeArrivee');
            $table->date('dateDepart');
            $table->time('heureDepart');
            $table->unsignedBigInteger('idAgent');
            $table->unsignedBigInteger('idCompagnie');
            $table->timestamps();

            $table->foreign('idAgent')->references('idAgent')->on('agents')->onDelete('cascade');
            $table->foreign('idCompagnie')->references('idCompagnie')->on('compagnies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trajets');
    }
};
