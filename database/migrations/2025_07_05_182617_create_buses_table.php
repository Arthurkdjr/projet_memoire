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
    Schema::create('bus', function (Blueprint $table) {
        $table->id('idBus'); // clé primaire personnalisée
        $table->string('immatriculation')->unique();
        $table->integer('capacite');
        $table->timestamps();
    });



    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bus');
    }
};
