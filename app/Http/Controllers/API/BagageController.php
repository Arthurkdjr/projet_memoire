<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Bagage;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BagageController extends Controller
{
    /**
     * Afficher la liste des bagages
     */
    public function index(): JsonResponse
    {
        $bagages = Bagage::with(['reservation.utilisateur', 'reservation.trajet'])->get();
        
        return response()->json([
            'success' => true,
            'data' => $bagages,
            'message' => 'Bagages récupérés avec succès'
        ]);
    }

    /**
     * Afficher un bagage spécifique
     */
    public function show($id): JsonResponse
    {
        $bagage = Bagage::with(['reservation.utilisateur', 'reservation.trajet'])->find($id);
        
        if (!$bagage) {
            return response()->json([
                'success' => false,
                'message' => 'Bagage non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $bagage,
            'message' => 'Bagage récupéré avec succès'
        ]);
    }

    /**
     * Créer un nouveau bagage
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idReservation' => 'required|exists:reservations,idReservation',
            'description' => 'required|string|max:255',
            'poids' => 'nullable|numeric|min:0|max:100',
            'dimensions' => 'nullable|string|max:100',
            'type_bagage' => 'required|in:valise,sac,carton,colis',
            'tarif_supplement' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $bagage = Bagage::create($request->all());

        return response()->json([
            'success' => true,
            'data' => $bagage->load(['reservation.utilisateur', 'reservation.trajet']),
            'message' => 'Bagage créé avec succès'
        ], 201);
    }

    /**
     * Mettre à jour un bagage
     */
    public function update(Request $request, $id): JsonResponse
    {
        $bagage = Bagage::find($id);
        
        if (!$bagage) {
            return response()->json([
                'success' => false,
                'message' => 'Bagage non trouvé'
            ], 404);
        }

        $request->validate([
            'description' => 'sometimes|string|max:255',
            'poids' => 'nullable|numeric|min:0|max:100',
            'dimensions' => 'nullable|string|max:100',
            'type_bagage' => 'sometimes|in:valise,sac,carton,colis',
            'tarif_supplement' => 'nullable|numeric|min:0',
            'statut' => 'sometimes|in:enregistre,charge,decharge,livre',
            'notes' => 'nullable|string',
        ]);

        $bagage->update($request->all());

        return response()->json([
            'success' => true,
            'data' => $bagage->load(['reservation.utilisateur', 'reservation.trajet']),
            'message' => 'Bagage mis à jour avec succès'
        ]);
    }

    // Mes bagages (pour l'utilisateur connecté)
    public function mesBagages(Request $request)
    {
        $user = $request->user();
        $bagages = Bagage::whereHas('reservation', function($query) use ($user) {
            $query->where('idVoyageur', $user->id);
        })->with(['reservation.trajet'])
        ->orderBy('created_at', 'desc')
        ->get();
        
        return response()->json([
            'success' => true,
            'data' => $bagages,
            'message' => 'Mes bagages récupérés avec succès'
        ]);
    }

    /**
     * Supprimer un bagage
     */
    public function destroy($id): JsonResponse
    {
        $bagage = Bagage::find($id);
        
        if (!$bagage) {
            return response()->json([
                'success' => false,
                'message' => 'Bagage non trouvé'
            ], 404);
        }

        $bagage->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bagage supprimé avec succès'
        ]);
    }

    /**
     * Obtenir les bagages d'une réservation
     */
    public function parReservation($idReservation): JsonResponse
    {
        $reservation = Reservation::find($idReservation);
        
        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        $bagages = $reservation->bagages;

        return response()->json([
            'success' => true,
            'data' => $bagages,
            'message' => 'Bagages de la réservation récupérés avec succès'
        ]);
    }

    /**
     * Obtenir les bagages par statut
     */
    public function parStatut($statut): JsonResponse
    {
        $bagages = Bagage::parStatut($statut)
            ->with(['reservation.utilisateur', 'reservation.trajet'])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bagages,
            'message' => "Bagages avec le statut '{$statut}' récupérés avec succès"
        ]);
    }

    /**
     * Changer le statut d'un bagage
     */
    public function changerStatut(Request $request, $id): JsonResponse
    {
        $request->validate([
            'statut' => 'required|in:enregistre,charge,decharge,livre'
        ]);

        $bagage = Bagage::find($id);
        
        if (!$bagage) {
            return response()->json([
                'success' => false,
                'message' => 'Bagage non trouvé'
            ], 404);
        }

        $ancienStatut = $bagage->statut;
        $bagage->statut = $request->statut;
        $bagage->save();

        return response()->json([
            'success' => true,
            'data' => $bagage->load(['reservation.utilisateur', 'reservation.trajet']),
            'message' => "Statut du bagage changé de '{$ancienStatut}' à '{$request->statut}'"
        ]);
    }

    /**
     * Calculer le tarif total des bagages d'une réservation
     */
    public function calculerTarifTotal($idReservation): JsonResponse
    {
        $reservation = Reservation::find($idReservation);
        
        if (!$reservation) {
            return response()->json([
                'success' => false,
                'message' => 'Réservation non trouvée'
            ], 404);
        }

        $bagages = $reservation->bagages;
        $tarifTotal = $bagages->sum('tarif_supplement');
        $nombreBagages = $bagages->count();

        return response()->json([
            'success' => true,
            'data' => [
                'idReservation' => $idReservation,
                'nombre_bagages' => $nombreBagages,
                'tarif_total' => $tarifTotal,
                'tarif_formate' => number_format($tarifTotal, 0, ',', ' ') . ' XAF',
                'bagages' => $bagages
            ],
            'message' => 'Tarif total des bagages calculé avec succès'
        ]);
    }
}
