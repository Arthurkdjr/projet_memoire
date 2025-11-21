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
        Schema::create('statistique_voyages', function (Blueprint $table) {
            $table->id('idStatistique');
            $table->unsignedBigInteger('idTrajet');
            $table->integer('nombrePassagers');
            $table->timestamps();

            $table->foreign('idTrajet')->references('idTrajet')->on('trajets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statistique_voyages');
    }
};
