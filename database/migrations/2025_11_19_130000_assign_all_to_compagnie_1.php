<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Attribue tous les bus, trajets et incidents à la compagnie ID=1
     */
    public function up(): void
    {
        $compagnieId = 1;

        // Vérifier que la compagnie existe, sinon la créer
        $compagnieExists = DB::table('compagnies')->where('idCompagnie', $compagnieId)->exists();
        
        if (!$compagnieExists) {
            // Vérifier s'il y a déjà des compagnies
            $existingCompagnie = DB::table('compagnies')->first();
            
            if ($existingCompagnie) {
                // Utiliser la première compagnie existante
                $compagnieId = $existingCompagnie->idCompagnie;
            } else {
                // Créer une nouvelle compagnie
                // Vérifier quels champs existent dans la table compagnies
                $compagnieFields = [
                    'nom' => 'Compagnie Principale',
                    'adresse' => 'Adresse principale',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                
                // Ajouter les champs optionnels s'ils existent dans la table
                if (Schema::hasColumn('compagnies', 'telephone')) {
                    $compagnieFields['telephone'] = '+237 XXX XXX XXX';
                }
                if (Schema::hasColumn('compagnies', 'email')) {
                    $compagnieFields['email'] = 'contact@compagnie.com';
                }
                if (Schema::hasColumn('compagnies', 'description')) {
                    $compagnieFields['description'] = 'Compagnie principale du système de transport';
                }
                if (Schema::hasColumn('compagnies', 'ville')) {
                    $compagnieFields['ville'] = 'Yaoundé';
                }
                if (Schema::hasColumn('compagnies', 'pays')) {
                    $compagnieFields['pays'] = 'Cameroun';
                }
                if (Schema::hasColumn('compagnies', 'site_web')) {
                    $compagnieFields['site_web'] = 'https://compagnie-principale.com';
                }
                
                // Insérer la compagnie et récupérer l'ID
                $insertedId = DB::table('compagnies')->insertGetId($compagnieFields);
                
                // Si l'ID inséré n'est pas 1, utiliser cet ID à la place
                if ($insertedId != $compagnieId) {
                    $compagnieId = $insertedId;
                }
            }
        }

        // 1. Attribuer tous les bus à la compagnie ID=1
        DB::table('bus')
            ->where(function($query) use ($compagnieId) {
                $query->whereNull('idCompagnie')
                      ->orWhere('idCompagnie', '!=', $compagnieId);
            })
            ->update(['idCompagnie' => $compagnieId]);

        // 2. Attribuer tous les trajets à la compagnie ID=1
        DB::table('trajets')
            ->where(function($query) use ($compagnieId) {
                $query->whereNull('idCompagnie')
                      ->orWhere('idCompagnie', '!=', $compagnieId);
            })
            ->update(['idCompagnie' => $compagnieId]);

        // 3. Attribuer tous les agents à la compagnie ID=1 (s'ils n'en ont pas)
        DB::table('agents')
            ->whereNull('idCompagnie')
            ->update(['idCompagnie' => $compagnieId]);

        // Note: Les incidents n'ont pas directement idCompagnie, 
        // mais ils sont liés aux trajets qui ont maintenant idCompagnie = 1
        
        // Note: Les chauffeurs n'ont pas directement idCompagnie,
        // mais ils sont liés aux bus via idChauffeur dans la table bus
        // Les bus ont maintenant idCompagnie = 1, donc les chauffeurs sont indirectement liés
    }

    /**
     * Reverse the migrations.
     * ATTENTION: Cette opération ne peut pas être complètement inversée
     * car nous ne connaissons pas les valeurs originales
     */
    public function down(): void
    {
        // Cette migration ne peut pas être complètement inversée
        // car nous ne connaissons pas les valeurs originales
        
        // Optionnel: Remettre à null (mais cela peut casser les relations)
        // DB::table('bus')->update(['idCompagnie' => null]);
        // DB::table('trajets')->update(['idCompagnie' => null]);
        // DB::table('agents')->update(['idCompagnie' => null]);
        
        // Il est recommandé de ne pas inverser cette migration
        // ou de le faire manuellement avec les bonnes valeurs
    }
};

