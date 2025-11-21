<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class ZoneController extends Controller
{
    /**
     * Afficher la liste des zones
     */
    public function index(): JsonResponse
    {
        $zones = Cache::remember('zones_actives', 3600, function () {
            return Zone::actives()->get();
        });
        
        return response()->json([
            'success' => true,
            'data' => $zones,
            'message' => 'Zones récupérées avec succès'
        ]);
    }

    /**
     * Afficher une zone spécifique
     */
    public function show($id): JsonResponse
    {
        $zone = Zone::find($id);
        
        if (!$zone) {
            return response()->json([
                'success' => false,
                'message' => 'Zone non trouvée'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $zone,
            'message' => 'Zone récupérée avec succès'
        ]);
    }

    /**
     * Créer une nouvelle zone
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom' => 'required|string|max:100',
            'description' => 'nullable|string',
            'type_zone' => 'required|in:quartier,centre_ville,peripherie',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $zone = Zone::create($request->all());
        
        // Invalider le cache des zones
        Cache::forget('zones_actives');

        return response()->json([
            'success' => true,
            'data' => $zone,
            'message' => 'Zone créée avec succès'
        ], 201);
    }

    /**
     * Mettre à jour une zone
     */
    public function update(Request $request, $id): JsonResponse
    {
        $zone = Zone::find($id);
        
        if (!$zone) {
            return response()->json([
                'success' => false,
                'message' => 'Zone non trouvée'
            ], 404);
        }

        $request->validate([
            'nom' => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'type_zone' => 'sometimes|in:quartier,centre_ville,peripherie',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $zone->update($request->all());
        
        // Invalider le cache des zones
        Cache::forget('zones_actives');

        return response()->json([
            'success' => true,
            'data' => $zone,
            'message' => 'Zone mise à jour avec succès'
        ]);
    }

    /**
     * Supprimer une zone
     */
    public function destroy($id): JsonResponse
    {
        $zone = Zone::find($id);
        
        if (!$zone) {
            return response()->json([
                'success' => false,
                'message' => 'Zone non trouvée'
            ], 404);
        }

        $zone->delete();
        
        // Invalider le cache des zones
        Cache::forget('zones_actives');

        return response()->json([
            'success' => true,
            'message' => 'Zone supprimée avec succès'
        ]);
    }

    /**
     * Obtenir les zones par type
     */
    public function parType($type): JsonResponse
    {
        $zones = Zone::actives()->parType($type)->get();
        
        return response()->json([
            'success' => true,
            'data' => $zones,
            'message' => "Zones de type {$type} récupérées avec succès"
        ]);
    }

    /**
     * Obtenir les zones proches d'un point
     */
    public function proches(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'distance' => 'nullable|numeric|min:0.1|max:50'
        ]);

        $distance = $request->get('distance', 5); // 5km par défaut
        
        $zones = Zone::actives()
            ->procheDe($request->latitude, $request->longitude, $distance)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $zones,
            'message' => "Zones dans un rayon de {$distance}km récupérées avec succès"
        ]);
    }
}
