<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trajets', function (Blueprint $table) {
            $table->decimal('prix', 10, 2)->nullable();
            $table->enum('statut', ['actif', 'annule', 'termine', 'en_cours'])->default('actif');
            $table->enum('type_trajet', ['urbain', 'interurbain'])->default('urbain');
            $table->integer('duree_estimee')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->unsignedBigInteger('idBus')->nullable();
            $table->foreign('idBus')->references('idBus')->on('bus')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trajets', function (Blueprint $table) {
            $table->dropForeign(['idBus']);
            $table->dropColumn(['prix', 'statut', 'type_trajet', 'duree_estimee', 'distance_km', 'idBus']);
        });
    }
};
