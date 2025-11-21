<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\User;

class AgentHelperService
{
    /**
     * Récupérer l'agent correspondant à un utilisateur
     * Priorise les agents qui ont une compagnie assignée
     */
    public static function getAgentFromUser(?User $user): ?Agent
    {
        if (!$user || $user->role !== 'agent') {
            return null;
        }

        // Essayer de trouver l'agent par email d'abord
        $agent = Agent::where('email', $user->email)->first();
        
        // Si pas trouvé par email, chercher par nom et prénom
        if (!$agent) {
            $agent = Agent::where('nom', $user->nom)
                ->where('prenom', $user->prenom)
                ->first();
        }
        
        // Si toujours pas trouvé ou si l'agent trouvé n'a pas de compagnie,
        // chercher un agent avec ce nom/prénom qui a une compagnie
        if (!$agent || !$agent->idCompagnie) {
            $agentAvecCompagnie = Agent::where('nom', $user->nom)
                ->where('prenom', $user->prenom)
                ->whereNotNull('idCompagnie')
                ->first();
            
            if ($agentAvecCompagnie) {
                $agent = $agentAvecCompagnie;
            }
        }
        
        return $agent;
    }

    /**
     * Vérifier si l'agent a une compagnie assignée
     */
    public static function hasCompany(?Agent $agent): bool
    {
        return $agent && $agent->idCompagnie !== null;
    }

    /**
     * Vérifier si l'agent peut accéder à une ressource d'une compagnie
     */
    public static function canAccessCompanyResource(?Agent $agent, ?int $resourceCompanyId): bool
    {
        if (!$agent || !$resourceCompanyId) {
            return false;
        }
        
        return $agent->idCompagnie === $resourceCompanyId;
    }
}

