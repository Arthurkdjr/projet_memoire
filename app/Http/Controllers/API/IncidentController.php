<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\IncidentService;
use App\Services\AgentHelperService;
use App\Http\Requests\IncidentRequest;
use Illuminate\Http\Request;
use App\Models\Incident;
use Illuminate\Http\JsonResponse;

class IncidentController extends Controller
{
    protected IncidentService $incidentService;

    public function __construct(IncidentService $incidentService)
    {
        $this->incidentService = $incidentService;
    }

    // Liste des incidents
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Incident::with(['trajet', 'agent', 'bus']);

        // Si l'utilisateur est un agent, filtrer par sa compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Filtrer les incidents des trajets de la compagnie de l'agent
                $query->whereHas('trajet', function($q) use ($agent) {
                    $q->where('idCompagnie', $agent->idCompagnie);
                });
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, filtrer par ses incidents
                $query->where('idAgent', $agent->idAgent);
            }
        }

        // Filtrer par idTrajet si fourni
        $idTrajet = $request->query('idTrajet');
        if ($idTrajet) {
            $query->where('idTrajet', $idTrajet);
        }

        $incidents = $query->orderBy('dateIncident', 'desc')->get();
        return response()->json($incidents, 200);
    }

    // Création d'un incident
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'idTrajet' => 'required|exists:trajets,idTrajet',
            'description' => 'required|string',
            'type' => 'required|string',
            'idBus' => 'nullable|exists:bus,idBus',
            'idAgent' => 'nullable|exists:agents,idAgent',
        ]);

        // Si l'utilisateur est un agent, assigner automatiquement son ID
        $idAgent = $request->idAgent;
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            if ($agent) {
                $idAgent = $agent->idAgent;
            }
        }

        $incident = Incident::create([
            'idTrajet' => $request->idTrajet,
            'description' => $request->description,
            'dateIncident' => now(),
            'statut' => 'ouvert',
            'type' => $request->type,
            'idBus' => $request->idBus,
            'idAgent' => $idAgent,
        ]);

        return response()->json($incident->load(['trajet', 'agent', 'bus']), 201);
    }

    // Afficher un incident par ID
    public function show(Request $request, $id)
    {
        // S'assurer que l'ID est un entier
        if (!is_numeric($id)) {
            return response()->json(['message' => 'ID invalide'], 400);
        }
        
        $incident = Incident::with(['trajet', 'agent', 'bus'])->where('idIncident', (int) $id)->first();
        
        if (!$incident) {
            return response()->json(['message' => 'Incident non trouvé'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à cet incident
        $user = $request->user();
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Vérifier que l'incident appartient à un trajet de la compagnie de l'agent
                if ($incident->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, vérifier qu'il est assigné à l'incident
                if ($incident->idAgent !== $agent->idAgent) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            }
        }

        return response()->json($incident, 200);
    }

    // Mise à jour d'un incident
    public function update(IncidentRequest $request, $id)
    {
        $user = $request->user();
        $incident = Incident::where('idIncident', $id)->first();
        
        if (!$incident) {
            return response()->json(['message' => 'Incident non trouvé'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à cet incident
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Vérifier que l'incident appartient à un trajet de la compagnie de l'agent
                if ($incident->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, vérifier qu'il est assigné à l'incident
                if ($incident->idAgent !== $agent->idAgent) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            }
        }

        // Si l'utilisateur est un agent et qu'aucun idAgent n'est fourni, assigner automatiquement
        $data = $request->validated();
        if ($user && $user->role === 'agent' && !isset($data['idAgent'])) {
            $agent = AgentHelperService::getAgentFromUser($user);
            if ($agent) {
                $data['idAgent'] = $agent->idAgent;
            }
        }

        $incident->update($data);
        return response()->json($incident->load(['trajet', 'agent', 'bus']), 200);
    }

    // Suppression d'un incident
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $incident = Incident::where('idIncident', $id)->first();
        
        if (!$incident) {
            return response()->json(['message' => 'Incident non trouvé'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à cet incident
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Vérifier que l'incident appartient à un trajet de la compagnie de l'agent
                if ($incident->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, vérifier qu'il est assigné à l'incident
                if ($incident->idAgent !== $agent->idAgent) {
                    return response()->json(['message' => 'Accès non autorisé à cet incident'], 403);
                }
            }
        }

        $incident->delete();
        return response()->json(['message' => 'Incident supprimé avec succès'], 200);
    }

    public function incidentsOuverts(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Incident::with(['trajet', 'agent', 'bus'])->where('statut', 'ouvert');

        // Si l'utilisateur est un agent, filtrer par sa compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Filtrer les incidents des trajets de la compagnie de l'agent
                $query->whereHas('trajet', function($q) use ($agent) {
                    $q->where('idCompagnie', $agent->idCompagnie);
                });
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, filtrer par ses incidents
                $query->where('idAgent', $agent->idAgent);
            }
        }

        $incidents = $query->orderBy('dateIncident', 'desc')->get();
        return response()->json($incidents);
    }

    public function filtrer(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Incident::with(['trajet', 'agent', 'bus']);

        // Si l'utilisateur est un agent, filtrer par sa compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Filtrer les incidents des trajets de la compagnie de l'agent
                $query->whereHas('trajet', function($q) use ($agent) {
                    $q->where('idCompagnie', $agent->idCompagnie);
                });
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, filtrer par ses incidents
                $query->where('idAgent', $agent->idAgent);
            }
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('idTrajet')) {
            $query->where('idTrajet', $request->idTrajet);
        }
        if ($request->filled('idBus')) {
            $query->where('idBus', $request->idBus);
        }
        if ($request->filled('idAgent')) {
            $query->where('idAgent', $request->idAgent);
        }

        $incidents = $query->orderBy('dateIncident', 'desc')->get();
        return response()->json($incidents);
    }
}
