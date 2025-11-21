<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Horaire;
use App\Models\Trajet;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class HoraireController extends Controller
{
    /**
     * Afficher la liste des horaires
     */
    public function index(): JsonResponse
    {
        $horaires = Horaire::actifs()->with('trajet')->get();
        
        return response()->json([
            'success' => true,
            'data' => $horaires,
            'message' => 'Horaires récupérés avec succès'
        ]);
    }

    /**
     * Afficher un horaire spécifique
     */
    public function show($id): JsonResponse
    {
        $horaire = Horaire::with('trajet')->find($id);
        
        if (!$horaire) {
            return response()->json([
                'success' => false,
                'message' => 'Horaire non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $horaire,
            'message' => 'Horaire récupéré avec succès'
        ]);
    }

    /**
     * Créer un nouvel horaire
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idTrajet' => 'required|exists:trajets,idTrajet',
            'heure_depart' => 'required|date_format:H:i',
            'heure_arrivee_prevue' => 'required|date_format:H:i|after:heure_depart',
            'jours_semaine' => 'required|string',
            'type_horaire' => 'nullable|in:regulier,special,fete',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
        ]);

        $horaire = Horaire::create($request->all());

        return response()->json([
            'success' => true,
            'data' => $horaire->load('trajet'),
            'message' => 'Horaire créé avec succès'
        ], 201);
    }

    /**
     * Mettre à jour un horaire
     */
    public function update(Request $request, $id): JsonResponse
    {
        $horaire = Horaire::find($id);
        
        if (!$horaire) {
            return response()->json([
                'success' => false,
                'message' => 'Horaire non trouvé'
            ], 404);
        }

        $request->validate([
            'idTrajet' => 'sometimes|exists:trajets,idTrajet',
            'heure_depart' => 'sometimes|date_format:H:i',
            'heure_arrivee_prevue' => 'sometimes|date_format:H:i|after:heure_depart',
            'jours_semaine' => 'sometimes|string',
            'type_horaire' => 'nullable|in:regulier,special,fete',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after:date_debut',
        ]);

        $horaire->update($request->all());

        return response()->json([
            'success' => true,
            'data' => $horaire->load('trajet'),
            'message' => 'Horaire mis à jour avec succès'
        ]);
    }

    /**
     * Supprimer un horaire
     */
    public function destroy($id): JsonResponse
    {
        $horaire = Horaire::find($id);
        
        if (!$horaire) {
            return response()->json([
                'success' => false,
                'message' => 'Horaire non trouvé'
            ], 404);
        }

        $horaire->delete();

        return response()->json([
            'success' => true,
            'message' => 'Horaire supprimé avec succès'
        ]);
    }

    /**
     * Obtenir les horaires d'un trajet
     */
    public function parTrajet($idTrajet): JsonResponse
    {
        $trajet = Trajet::find($idTrajet);
        
        if (!$trajet) {
            return response()->json([
                'success' => false,
                'message' => 'Trajet non trouvé'
            ], 404);
        }

        $horaires = $trajet->horaires()->actifs()->get();

        return response()->json([
            'success' => true,
            'data' => $horaires,
            'message' => 'Horaires du trajet récupérés avec succès'
        ]);
    }

    /**
     * Obtenir les horaires par jour de la semaine
     */
    public function parJour($jour): JsonResponse
    {
        $horaires = Horaire::actifs()
            ->parJour($jour)
            ->with('trajet')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $horaires,
            'message' => "Horaires du {$jour} récupérés avec succès"
        ]);
    }

    /**
     * Obtenir les horaires actifs pour une date donnée
     */
    public function parDate(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date'
        ]);

        $date = \Carbon\Carbon::parse($request->date);
        $horaires = Horaire::actifs()
            ->with('trajet')
            ->get()
            ->filter(function ($horaire) use ($date) {
                return $horaire->estActifPourDate($date);
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $horaires,
            'message' => "Horaires actifs pour le {$date->format('d/m/Y')} récupérés avec succès"
        ]);
    }
}
