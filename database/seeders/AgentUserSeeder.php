<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Agent;
use App\Models\Compagnie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AgentUserSeeder extends Seeder
{
    /**
     * Créer un utilisateur avec le rôle agent pour l'authentification
     * et lier cet utilisateur à un agent existant
     */
    public function run(): void
    {
        // Récupérer ou créer une compagnie
        $compagnie = Compagnie::firstOrCreate(
            ['nom' => 'Express Voyages Agent'],
            [
                'nom' => 'Express Voyages Agent',
                'description' => 'Compagnie assignée à l\'agent de test',
                'email' => 'contact@express-agent.cm',
                'telephone' => '+237 6XX XXX XXX',
                'adresse' => 'Gare routière, Yaoundé',
                'ville' => 'Yaoundé',
                'pays' => 'Cameroun',
            ]
        );
        
        $this->command->info('✅ Compagnie: ' . $compagnie->nom . ' (ID: ' . $compagnie->idCompagnie . ')');

        // Récupérer ou créer un agent et lui assigner la compagnie
        $agent = Agent::firstOrCreate(
            ['email' => 'agent.test@example.com'],
            [
                'nom' => 'Agent',
                'prenom' => 'Test',
                'email' => 'agent.test@example.com',
                'motDePasse' => Hash::make('password'),
                'idCompagnie' => $compagnie->idCompagnie,
            ]
        );
        
        // Si l'agent existe déjà mais n'a pas de compagnie, lui assigner
        if (!$agent->idCompagnie) {
            $agent->idCompagnie = $compagnie->idCompagnie;
            $agent->save();
        }
        
        $this->command->info('✅ Agent créé: ' . $agent->prenom . ' ' . $agent->nom);

        // S'assurer que tous les agents existants avec le même nom/prénom ont une compagnie
        $agentsSansCompagnie = Agent::where('nom', 'Agent')
            ->where('prenom', 'Test')
            ->whereNull('idCompagnie')
            ->get();
        
        foreach ($agentsSansCompagnie as $agentSansCompagnie) {
            $agentSansCompagnie->idCompagnie = $compagnie->idCompagnie;
            $agentSansCompagnie->save();
            $this->command->info('✅ Compagnie assignée à l\'agent ID: ' . $agentSansCompagnie->idAgent);
        }

        // Créer un utilisateur avec le rôle "agent" pour l'authentification
        // Utiliser le même email que l'agent pour faciliter la correspondance
        $user = User::firstOrCreate(
            ['email' => 'agent.user@example.com'],
            [
                'nom' => $agent->nom,
                'prenom' => $agent->prenom,
                'email' => 'agent.user@example.com',
                'password' => Hash::make('password'),
                'role' => 'agent',
                'telephone' => '+237 6XX XXX XXX',
            ]
        );
        
        // S'assurer que l'utilisateur a les mêmes nom/prénom que l'agent pour faciliter la correspondance
        if ($user->nom !== $agent->nom || $user->prenom !== $agent->prenom) {
            $user->nom = $agent->nom;
            $user->prenom = $agent->prenom;
            $user->save();
        }

        $this->command->info('');
        $this->command->info('✅ ============================================');
        $this->command->info('✅ UTILISATEUR AGENT CRÉÉ POUR AUTHENTIFICATION');
        $this->command->info('✅ ============================================');
        $this->command->info('');
        $this->command->info('📧 Email: agent.user@example.com');
        $this->command->info('🔑 Mot de passe: password');
        $this->command->info('👤 Rôle: agent');
        $this->command->info('🆔 ID User: ' . $user->id);
        $this->command->info('');
        $this->command->info('📋 Agent (ID Agent): ' . $agent->idAgent);
        $this->command->info('   - Nom: ' . $agent->prenom . ' ' . $agent->nom);
        $this->command->info('   - Email Agent: ' . $agent->email);
        $this->command->info('   - Compagnie assignée: ' . ($agent->compagnie ? $agent->compagnie->nom : 'AUCUNE'));
        $this->command->info('');
        $this->command->info('🏢 Compagnie assignée (ID Compagnie): ' . $compagnie->idCompagnie);
        $this->command->info('   - Nom: ' . $compagnie->nom);
        $this->command->info('');
        $this->command->info('🔗 Endpoints disponibles (avec authentification):');
        $this->command->info('   1. POST /api/login (avec agent.user@example.com)');
        $this->command->info('   2. POST /api/trajets (créer un trajet)');
        $this->command->info('   3. GET /api/trajets (lister les trajets)');
        $this->command->info('   4. POST /api/incidents (créer un incident)');
        $this->command->info('   5. GET /api/arrets (lister les arrêts)');
        $this->command->info('');
    }
}

