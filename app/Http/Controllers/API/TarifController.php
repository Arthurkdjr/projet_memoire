<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Tarif;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TarifController extends Controller
{
    /**
     * Afficher la liste des tarifs
     */
    public function index(): JsonResponse
    {
        $tarifs = Cache::remember('tarifs_actifs', 3600, function () {
            return Tarif::actifs()->with(['zoneDepart', 'zoneArrivee'])->get();
        });
        
        return response()->json([
            'success' => true,
            'data' => $tarifs,
            'message' => 'Tarifs récupérés avec succès'
        ]);
    }

    /**
     * Afficher un tarif spécifique
     */
    public function show($id): JsonResponse
    {
        $tarif = Tarif::with(['zoneDepart', 'zoneArrivee'])->find($id);
        
        if (!$tarif) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $tarif,
            'message' => 'Tarif récupéré avec succès'
        ]);
    }

    /**
     * Créer un nouveau tarif
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idZoneDepart' => 'required|exists:zones,idZone',
            'idZoneArrivee' => 'nullable|exists:zones,idZone',
            'prix_base' => 'required|numeric|min:0',
            'prix_heure_pointe' => 'nullable|numeric|min:0',
            'prix_nuit' => 'nullable|numeric|min:0',
            'prix_weekend' => 'nullable|numeric|min:0',
            'devise' => 'nullable|string|max:3',
        ]);

        $tarif = Tarif::create($request->all());
        
        // Invalider le cache des tarifs
        Cache::forget('tarifs_actifs');

        return response()->json([
            'success' => true,
            'data' => $tarif->load(['zoneDepart', 'zoneArrivee']),
            'message' => 'Tarif créé avec succès'
        ], 201);
    }

    /**
     * Mettre à jour un tarif
     */
    public function update(Request $request, $id): JsonResponse
    {
        $tarif = Tarif::find($id);
        
        if (!$tarif) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif non trouvé'
            ], 404);
        }

        $request->validate([
            'idZoneDepart' => 'sometimes|exists:zones,idZone',
            'idZoneArrivee' => 'nullable|exists:zones,idZone',
            'prix_base' => 'sometimes|numeric|min:0',
            'prix_heure_pointe' => 'nullable|numeric|min:0',
            'prix_nuit' => 'nullable|numeric|min:0',
            'prix_weekend' => 'nullable|numeric|min:0',
            'devise' => 'nullable|string|max:3',
        ]);

        $tarif->update($request->all());
        
        // Invalider le cache des tarifs
        Cache::forget('tarifs_actifs');

        return response()->json([
            'success' => true,
            'data' => $tarif->load(['zoneDepart', 'zoneArrivee']),
            'message' => 'Tarif mis à jour avec succès'
        ]);
    }

    /**
     * Supprimer un tarif
     */
    public function destroy($id): JsonResponse
    {
        $tarif = Tarif::find($id);
        
        if (!$tarif) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif non trouvé'
            ], 404);
        }

        $tarif->delete();
        
        // Invalider le cache des tarifs
        Cache::forget('tarifs_actifs');

        return response()->json([
            'success' => true,
            'message' => 'Tarif supprimé avec succès'
        ]);
    }

    /**
     * Calculer le prix d'un trajet
     */
    public function calculerPrix(Request $request): JsonResponse
    {
        $request->validate([
            'idZoneDepart' => 'required|exists:zones,idZone',
            'idZoneArrivee' => 'nullable|exists:zones,idZone',
            'date' => 'nullable|date',
            'heure' => 'nullable|date_format:H:i',
        ]);

        $tarif = Tarif::actifs()
            ->parZones($request->idZoneDepart, $request->idZoneArrivee)
            ->first();

        if (!$tarif) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun tarif trouvé pour cette route'
            ], 404);
        }

        $date = $request->date ? \Carbon\Carbon::parse($request->date) : null;
        $heure = $request->heure ? \Carbon\Carbon::parse($request->heure) : null;
        
        $prix = $tarif->calculerPrix($date, $heure);

        return response()->json([
            'success' => true,
            'data' => [
                'tarif' => $tarif,
                'prix_calcule' => $prix,
                'prix_formate' => number_format($prix, 0, ',', ' ') . ' ' . $tarif->devise,
                'facteurs_appliques' => [
                    'heure_pointe' => $heure && $tarif->prix_heure_pointe && 
                        (($heure->hour >= 7 && $heure->hour <= 9) || ($heure->hour >= 17 && $heure->hour <= 19)),
                    'nuit' => $heure && $tarif->prix_nuit && ($heure->hour >= 22 || $heure->hour <= 6),
                    'weekend' => $date && $tarif->prix_weekend && $date->isWeekend()
                ]
            ],
            'message' => 'Prix calculé avec succès'
        ]);
    }

    /**
     * Obtenir les tarifs par zones
     */
    public function parZones($zoneDepart, $zoneArrivee): JsonResponse
    {
        $tarifs = Tarif::actifs()
            ->parZones($zoneDepart, $zoneArrivee)
            ->with(['zoneDepart', 'zoneArrivee'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tarifs,
            'message' => 'Tarifs récupérés avec succès'
        ]);
    }
}
