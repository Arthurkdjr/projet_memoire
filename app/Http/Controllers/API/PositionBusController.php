<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PositionBus;
use App\Models\Bus;
use Illuminate\Http\JsonResponse;

class PositionBusController extends Controller
{
    // Liste de toutes les positions des bus
    public function index(): JsonResponse
    {
        $positions = PositionBus::with(['bus'])
            ->latest()
            ->get()
            ->unique('bus_id')
            ->values();

        return response()->json($positions);
    }

    // Enregistrer une nouvelle position pour un bus
    public function store(Request $request, $bus_id): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $position = PositionBus::create([
            'bus_id' => $bus_id,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return response()->json($position, 201);
    }

    // Récupérer la dernière position d'un bus
    public function show($bus_id): JsonResponse
    {
        $position = PositionBus::where('bus_id', $bus_id)
            ->latest()
            ->first();

        if (!$position) {
            return response()->json(['message' => 'Aucune position trouvée pour ce bus.'], 404);
        }

        return response()->json($position);
    }

    // (Optionnel) Historique des positions d'un bus
    public function history($bus_id): JsonResponse
    {
        $positions = PositionBus::where('bus_id', $bus_id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($positions);
    }

    /**
     * Endpoint simplifié pour enregistrer la position
     * Utilise le bus du chauffeur connecté ou celui fourni dans la requête
     */
    public function storePosition(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'busId' => 'nullable|exists:bus,idBus',
            'chauffeurId' => 'nullable|exists:users,id',
            'vitesse' => 'nullable|numeric|min:0|max:200',
            'direction' => 'nullable|numeric|min:0|max:360',
        ]);

        $user = $request->user();
        $busId = null;

        // Si busId est fourni, l'utiliser
        if ($request->has('busId') && $request->input('busId')) {
            $busId = $request->input('busId');
        } 
        // Sinon, trouver le bus du chauffeur
        else {
            // Utiliser le chauffeurId fourni ou l'utilisateur connecté
            $chauffeurId = $request->input('chauffeurId') ?? ($user ? $user->id : null);
            
            if (!$chauffeurId) {
                return response()->json([
                    'message' => 'Chauffeur non identifié. Veuillez fournir chauffeurId ou être connecté.',
                ], 400);
            }

            // Vérifier que c'est bien un chauffeur
            if ($user && $user->id != $chauffeurId && $user->role !== 'admin') {
                return response()->json([
                    'message' => 'Vous ne pouvez enregistrer que votre propre position.',
                ], 403);
            }

            // Trouver le bus du chauffeur
            $bus = Bus::where('idChauffeur', $chauffeurId)->first();
            
            if (!$bus) {
                return response()->json([
                    'message' => 'Aucun bus assigné à ce chauffeur.',
                ], 404);
            }

            $busId = $bus->idBus;
        }

        // Créer la position
        $positionData = [
            'bus_id' => $busId,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ];

        // Ajouter vitesse et direction si fournis (seulement si la colonne existe)
        if ($request->has('vitesse') && $request->vitesse !== null) {
            $positionData['vitesse'] = $request->vitesse;
        }
        if ($request->has('direction') && $request->direction !== null) {
            $positionData['direction'] = $request->direction;
        }

        $position = PositionBus::create($positionData);

        return response()->json($position->load('bus'), 201);
    }
}
