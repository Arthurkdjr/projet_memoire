<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PointInteret;
use Illuminate\Http\JsonResponse;

class PointInteretController extends Controller
{
    // Liste de tous les points d'intérêt
    public function index(Request $request): JsonResponse
    {
        $query = PointInteret::query();

        // Filtrage par type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filtrage par zone
        if ($request->has('zone_id')) {
            $query->where('idZone', $request->zone_id);
        }

        // Recherche par proximité
        if ($request->has(['latitude', 'longitude', 'distance'])) {
            $query->procheDe($request->latitude, $request->longitude, $request->distance);
        }

        // Seulement les points actifs
        $query->actifs();

        $points = $query->with('zone')->get();

        return response()->json($points);
    }

    // Créer un nouveau point d'intérêt
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'type' => 'required|string|max:50',
            'description' => 'nullable|string',
            'adresse' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'telephone' => 'nullable|string|max:20',
            'horaires' => 'nullable|string',
            'idZone' => 'nullable|exists:zones,idZone',
        ]);

        $point = PointInteret::create($request->all());

        return response()->json($point, 201);
    }

    // Afficher un point d'intérêt spécifique
    public function show($id): JsonResponse
    {
        $point = PointInteret::with('zone')->findOrFail($id);

        return response()->json($point);
    }

    // Mettre à jour un point d'intérêt
    public function update(Request $request, $id): JsonResponse
    {
        $point = PointInteret::findOrFail($id);

        $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|string|max:50',
            'description' => 'nullable|string',
            'adresse' => 'nullable|string',
            'latitude' => 'sometimes|required|numeric|between:-90,90',
            'longitude' => 'sometimes|required|numeric|between:-180,180',
            'telephone' => 'nullable|string|max:20',
            'horaires' => 'nullable|string',
            'idZone' => 'nullable|exists:zones,idZone',
            'actif' => 'sometimes|boolean',
        ]);

        $point->update($request->all());

        return response()->json($point);
    }

    // Supprimer un point d'intérêt
    public function destroy($id): JsonResponse
    {
        $point = PointInteret::findOrFail($id);
        $point->delete();

        return response()->json(['message' => 'Point d\'intérêt supprimé avec succès']);
    }

    // Points d'intérêt proches d'une position
    public function proches(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'distance' => 'nullable|numeric|min:1|max:100',
        ]);

        $distance = $request->distance ?? 5; // 5km par défaut

        $points = PointInteret::actifs()
            ->procheDe($request->latitude, $request->longitude, $distance)
            ->with('zone')
            ->get()
            ->map(function ($point) use ($request) {
                $point->distance = $point->distanceVers($request->latitude, $request->longitude);
                return $point;
            })
            ->sortBy('distance')
            ->values();

        return response()->json($points);
    }
}
