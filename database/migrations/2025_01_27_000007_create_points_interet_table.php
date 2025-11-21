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
        Schema::create('points_interet', function (Blueprint $table) {
            $table->id('idPointInteret');
            $table->string('nom');
            $table->string('type')->default('general'); // hopital, ecole, marche, banque, restaurant
            $table->text('description')->nullable();
            $table->string('adresse')->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->string('telephone')->nullable();
            $table->string('horaires')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('points_interet');
    }
};
