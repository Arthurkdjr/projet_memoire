<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Compagnie;
use Illuminate\Database\Seeder;

class AssignAgentToCompagnie5Seeder extends Seeder
{
    /**
     * Assigner l'agent de test à la compagnie 5
     */
    public function run(): void
    {
        $compagnie = Compagnie::find(5);
        
        if (!$compagnie) {
            $this->command->error('❌ Compagnie ID 5 non trouvée');
            return;
        }
        
        // Trouver l'agent avec le nom "Agent Test"
        $agent = Agent::where('nom', 'Agent')
            ->where('prenom', 'Test')
            ->first();
        
        if (!$agent) {
            $this->command->error('❌ Agent non trouvé');
            return;
        }
        
        $ancienneCompagnie = $agent->idCompagnie;
        $agent->idCompagnie = $compagnie->idCompagnie;
        $agent->save();
        
        $this->command->info('✅ Agent assigné à la compagnie 5');
        $this->command->info("   Agent ID: {$agent->idAgent}");
        $this->command->info("   Nom: {$agent->prenom} {$agent->nom}");
        $this->command->info("   Ancienne compagnie: " . ($ancienneCompagnie ?? 'NULL'));
        $this->command->info("   Nouvelle compagnie: {$compagnie->idCompagnie} ({$compagnie->nom})");
    }
}

