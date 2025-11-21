<?php

namespace App\Services;

use App\Models\User;
use App\Models\Agent;
use App\Models\Trajet;
use App\Models\Reservation;
use App\Models\Paiement;
use App\Models\Incident;
use App\Models\Notification;
use Illuminate\Support\Facades\Hash;


class AgentService
{
    public function createAgent(array $data): Agent
    {
        return Agent::create($data);
    }

    public function getAgentById(int $id): ?Agent
    {
        return Agent::where('idAgent', $id)->first();
    }

    public function updateAgent(int $id, array $data): ?Agent
    {
        $agent = Agent::where('idAgent', $id)->first();
        if ($agent) {
            $agent->update($data);
        }
        return $agent;
    }

    public function deleteAgent(int $id): bool
    {
        $agent = Agent::where('idAgent', $id)->first();
        if ($agent) {
            return $agent->delete();
        }
        return false;
    }

    public function getAllAgents()
    {
        return Agent::all();
    }
}