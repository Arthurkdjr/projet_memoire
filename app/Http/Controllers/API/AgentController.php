<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AgentService;
use App\Http\Requests\AgentRequest;

class AgentController extends Controller
{
    protected AgentService $agentService;

    public function __construct(AgentService $agentService)
    {
        $this->agentService = $agentService;
    }

    // Liste de tous les agents
    public function index()
    {
        $agents = $this->agentService->getAllAgents();
        return response()->json($agents, 200);
    }

    // Création d'un agent
    public function store(AgentRequest $request)
    {
        $agent = $this->agentService->createAgent($request->validated());
        return response()->json($agent, 201);
    }

    // Afficher un agent par ID
    public function show($id)
    {
        $agent = $this->agentService->getAgentById($id);
        if (!$agent) {
            return response()->json(['message' => 'Agent non trouvé'], 404);
        }
        return response()->json($agent, 200);
    }

    // Mise à jour d'un agent
    public function update(AgentRequest $request, $id)
    {
        $agent = $this->agentService->updateAgent($id, $request->validated());
        if (!$agent) {
            return response()->json(['message' => 'Agent non trouvé'], 404);
        }
        return response()->json($agent, 200);
    }

    // Suppression d'un agent
    public function destroy($id)
    {
        $deleted = $this->agentService->deleteAgent($id);
        if (!$deleted) {
            return response()->json(['message' => 'Agent non trouvé ou déjà supprimé'], 404);
        }
        return response()->json(['message' => 'Agent supprimé avec succès'], 200);
    }
}
