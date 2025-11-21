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
        Schema::create('fidelite', function (Blueprint $table) {
            $table->id('idFidelite');
            $table->unsignedBigInteger('idUtilisateur');
            $table->integer('points_actuels')->default(0);
            $table->integer('points_totaux')->default(0);
            $table->string('niveau')->default('bronze'); // bronze, argent, or, platine
            $table->integer('voyages_effectues')->default(0);
            $table->decimal('montant_total_depense', 10, 2)->default(0);
            $table->date('date_dernier_voyage')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->foreign('idUtilisateur')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Annuler les migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fidelite');
    }
};
