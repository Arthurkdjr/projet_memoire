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
        Schema::table('paiements', function (Blueprint $table) {
            // Ajouter les champs nécessaires pour les passerelles de paiement
            $table->string('reference')->nullable()->after('modePaiement');
            $table->string('statut')->default('en_attente')->after('reference');
            $table->string('operateur_mobile')->nullable()->after('statut');
            $table->string('numero_telephone')->nullable()->after('operateur_mobile');
            $table->text('description')->nullable()->after('numero_telephone');
            $table->boolean('est_rembourse')->default(false)->after('description');
            $table->timestamp('date_remboursement')->nullable()->after('est_rembourse');
            $table->text('motif_remboursement')->nullable()->after('date_remboursement');
            $table->json('donnees_api')->nullable()->after('motif_remboursement');
            $table->string('devise')->default('XAF')->after('montant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn([
                'reference',
                'statut',
                'operateur_mobile',
                'numero_telephone',
                'description',
                'est_rembourse',
                'date_remboursement',
                'motif_remboursement',
                'donnees_api',
                'devise'
            ]);
        });
    }
};
