<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\BusRequest;
use App\Models\Bus;
use Illuminate\Http\Request;
use App\Services\AgentHelperService;

class BusController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Bus::query();
        $compagnieId = null;
        
        // Si l'utilisateur est un agent (pas admin), essayer de filtrer par compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            // Si l'agent est trouvé et a une compagnie, filtrer par cette compagnie
            if ($agent && $agent->idCompagnie) {
                $compagnieId = $agent->idCompagnie;
                
                // Si un compagnie_id est fourni dans la requête, vérifier qu'il correspond
                $requestedCompagnieId = $request->input('compagnie_id');
                if ($requestedCompagnieId && $requestedCompagnieId != $compagnieId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Vous ne pouvez voir que les bus de votre propre compagnie (ID: ' . $compagnieId . ').',
                        'data' => []
                    ], 403);
                }
                
                // Filtrer par la compagnie de l'agent
                $query->where('idCompagnie', $compagnieId);
            }
            // Si l'agent n'est pas trouvé ou n'a pas de compagnie, ne pas filtrer
            // mais retourner un message informatif
        } else {
            // Pour les admins ou autres utilisateurs, appliquer le filtre si fourni
            if ($request->has('compagnie_id')) {
                $query->where('idCompagnie', $request->input('compagnie_id'));
            }
        }
        
        $buses = $query->with(['compagnie', 'chauffeur'])->get();
        
        $response = [
            'success' => true,
            'data' => $buses,
            'total' => $buses->count()
        ];
        
        // Ajouter un message informatif si l'agent n'a pas de compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            if (!$agent) {
                $response['message'] = 'Agent non trouvé. Affichage de tous les bus.';
            } elseif (!$agent->idCompagnie) {
                $response['message'] = 'Aucune compagnie assignée. Affichage de tous les bus.';
            } else {
                $response['message'] = 'Bus de la compagnie ' . $compagnieId;
            }
        }
        
        return response()->json($response);
    }

    public function store(BusRequest $request)
    {
        $user = $request->user();
        
        // Si l'utilisateur est un agent, vérifier qu'il a une compagnie assignée
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent || !$agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucune compagnie assignée à cet agent. Veuillez contacter l\'administrateur.',
                ], 403);
            }
            
            // S'assurer que le bus est créé pour la compagnie de l'agent
            if ($request->has('idCompagnie') && $request->input('idCompagnie') != $agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez créer des bus que pour votre propre compagnie.',
                ], 403);
            }
            
            // Assigner automatiquement la compagnie de l'agent
            $request->merge(['idCompagnie' => $agent->idCompagnie]);
        }
        
        $bus = Bus::create($request->validated());
        return response()->json([
            'success' => true,
            'message' => 'Bus créé avec succès',
            'data' => $bus->load('compagnie')
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $bus = Bus::where('idBus', $id)->with(['compagnie', 'chauffeur'])->firstOrFail();
        
        // Si l'utilisateur est un agent, vérifier qu'il peut voir ce bus
        $user = $request->user();
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie && $bus->idCompagnie != $agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez voir que les bus de votre compagnie.',
                ], 403);
            }
        }
        
        return response()->json([
            'success' => true,
            'data' => $bus
        ]);
    }

    public function update(BusRequest $request, $id)
    {
        $user = $request->user();
        $bus = Bus::where('idBus', $id)->firstOrFail();
        
        // Si l'utilisateur est un agent, vérifier qu'il peut modifier ce bus
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent || !$agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucune compagnie assignée à cet agent. Veuillez contacter l\'administrateur.',
                ], 403);
            }
            
            // Vérifier que le bus appartient à la compagnie de l'agent
            if ($bus->idCompagnie != $agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez modifier que les bus de votre compagnie.',
                ], 403);
            }
            
            // Empêcher de changer la compagnie
            $data = $request->validated();
            unset($data['idCompagnie']);
            $request->merge($data);
        }
        
        $bus->update($request->validated());
        return response()->json([
            'success' => true,
            'message' => 'Bus mis à jour avec succès',
            'data' => $bus->load('compagnie')
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $bus = Bus::where('idBus', $id)->firstOrFail();
        
        // Si l'utilisateur est un agent, vérifier qu'il peut supprimer ce bus
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent || !$agent->idCompagnie || $bus->idCompagnie != $agent->idCompagnie) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez supprimer que les bus de votre compagnie.',
                ], 403);
            }
        }
        
        $bus->delete();
        return response()->json([
            'success' => true,
            'message' => 'Bus supprimé avec succès'
        ]);
    }

    /**
     * Récupère le bus assigné au chauffeur connecté
     */
    public function busChauffeur(Request $request)
    {
        $user = $request->user();
        
        // Vérifier que l'utilisateur est un chauffeur
        if ($user->role !== 'chauffeur') {
            return response()->json([
                'success' => false,
                'message' => 'Cette route est réservée aux chauffeurs.'
            ], 403);
        }
        
        // Récupérer le bus du chauffeur
        $bus = Bus::where('idChauffeur', $user->id)
            ->with(['compagnie', 'chauffeur'])
            ->first();
        
        if (!$bus) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun bus assigné à ce chauffeur.',
                'data' => null
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $bus
        ]);
    }
}
