<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Compagnie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AgentTestSeeder extends Seeder
{
    /**
     * Créer un agent de test avec une compagnie assignée
     */
    public function run(): void
    {
        // Récupérer ou créer une compagnie
        $compagnie = Compagnie::first();
        
        if (!$compagnie) {
            // Créer une compagnie si aucune n'existe
            $compagnie = Compagnie::create([
                'nom' => 'Express Voyages Test',
                'description' => 'Compagnie de test pour les agents',
                'email' => 'contact@express-test.cm',
                'telephone' => '+237 6XX XXX XXX',
                'adresse' => 'Gare routière principale, Yaoundé',
                'ville' => 'Yaoundé',
                'pays' => 'Cameroun',
            ]);
            $this->command->info('✅ Compagnie créée: ' . $compagnie->nom);
        }

        // Créer un agent de test
        $agent = Agent::firstOrCreate(
            ['email' => 'agent.test@example.com'],
            [
                'nom' => 'Agent',
                'prenom' => 'Test',
                'email' => 'agent.test@example.com',
                'motDePasse' => Hash::make('password'),
            ]
        );

        $this->command->info('✅ Agent créé:');
        $this->command->info('   - Nom: ' . $agent->prenom . ' ' . $agent->nom);
        $this->command->info('   - Email: ' . $agent->email);
        $this->command->info('   - Mot de passe: password');
        $this->command->info('   - ID Agent: ' . $agent->idAgent);
        $this->command->info('');
        $this->command->info('📌 Compagnie associée (via trajets):');
        $this->command->info('   - ID Compagnie: ' . $compagnie->idCompagnie);
        $this->command->info('   - Nom: ' . $compagnie->nom);
        $this->command->info('');
        $this->command->info('💡 Note: L\'agent est lié à la compagnie via les trajets.');
        $this->command->info('   Créez des trajets avec cet agent pour tester les fonctionnalités.');
    }
}

