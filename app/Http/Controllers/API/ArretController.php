<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Arret;
use Illuminate\Http\JsonResponse;

class ArretController extends Controller
{
    // Lister tous les arrêts (optionnellement filtrés par trajet)
    public function index(Request $request): JsonResponse
    {
        $query = Arret::query();
        
        // Filtrer par trajet_id si fourni dans la query string ou en paramètre de route
        if ($request->has('trajet_id')) {
            $query->where('trajet_id', $request->trajet_id);
        }
        
        $arrets = $query->orderBy('ordre')->get();
        return response()->json($arrets);
    }

    // Créer un nouvel arrêt pour un trajet
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'trajet_id' => 'required|integer|exists:trajets,id',
            'nom' => 'required|string|max:255',
            'ordre' => 'required|integer',
            'horaire' => 'nullable|date_format:H:i:s',
        ]);

        $arret = Arret::create([
            'trajet_id' => $request->trajet_id,
            'nom' => $request->nom,
            'ordre' => $request->ordre,
            'horaire' => $request->horaire,
        ]);

        return response()->json($arret, 201);
    }

    // Afficher le détail d'un arrêt
    public function show($id): JsonResponse
    {
        $arret = Arret::find($id);
        if (!$arret) {
            return response()->json(['message' => "Arrêt non trouvé"], 404);
        }
        return response()->json($arret);
    }

    // Mettre à jour un arrêt
    public function update(Request $request, $id): JsonResponse
    {
        $arret = Arret::find($id);
        if (!$arret) {
            return response()->json(['message' => "Arrêt non trouvé"], 404);
        }
        $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'ordre' => 'sometimes|required|integer',
            'horaire' => 'nullable|date_format:H:i:s',
            'trajet_id' => 'sometimes|required|integer|exists:trajets,id',
        ]);
        $arret->update($request->only(['nom', 'ordre', 'horaire', 'trajet_id']));
        return response()->json($arret);
    }

    // Supprimer un arrêt
    public function destroy($id): JsonResponse
    {
        $arret = Arret::find($id);
        if (!$arret) {
            return response()->json(['message' => "Arrêt non trouvé"], 404);
        }
        $arret->delete();
        return response()->json(['message' => "Arrêt supprimé avec succès"]);
    }
}
