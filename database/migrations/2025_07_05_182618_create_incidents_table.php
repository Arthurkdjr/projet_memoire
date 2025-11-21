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
        Schema::create('incidents', function (Blueprint $table) {
            $table->id('idIncident');
            $table->unsignedBigInteger('idTrajet');
            $table->text('description');
            $table->date('dateIncident');
            $table->string('statut');
            $table->timestamps();

            $table->foreign('idTrajet')->references('idTrajet')->on('trajets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
