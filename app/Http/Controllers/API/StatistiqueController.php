<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Reservation;
use App\Models\Incident;
use App\Models\Notification;
use App\Models\Paiement;
use App\Models\Trajet;
use App\Models\User;
use App\Models\Bus;

class StatistiqueController extends Controller
{
    // Statistiques globales
    public function globales(): JsonResponse
    {
        $reservations = Reservation::count();
        $incidents = Incident::count();
        $incidentsOuverts = Incident::where('statut', 'ouvert')->count();
        $notifications = Notification::count();
        $paiements = Paiement::sum('montant');

        return response()->json([
            'reservations' => $reservations,
            'incidents' => $incidents,
            'incidents_ouverts' => $incidentsOuverts,
            'notifications' => $notifications,
            'chiffre_affaires' => $paiements,
        ]);
    }

    // Statistiques générales pour tous les utilisateurs
    public function index(): JsonResponse
    {
        $totalUsers = User::count();
        $totalTrajets = Trajet::count();
        $totalReservations = Reservation::count();
        $totalPaiements = Paiement::count();
        $reservationsToday = Reservation::whereDate('created_at', today())->count();
        $paiementsToday = Paiement::whereDate('created_at', today())->count();
        $revenueTotal = Paiement::sum('montant');
        $revenueToday = Paiement::whereDate('created_at', today())->sum('montant');

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_users' => $totalUsers,
                'total_trajets' => $totalTrajets,
                'total_reservations' => $totalReservations,
                'total_paiements' => $totalPaiements,
                'reservations_today' => $reservationsToday,
                'paiements_today' => $paiementsToday,
                'revenue_total' => $revenueTotal,
                'revenue_today' => $revenueToday,
            ]
        ]);
    }

    // Taux de remplissage d'un trajet
    public function tauxRemplissageTrajet($idTrajet): JsonResponse
    {
        $trajet = Trajet::findOrFail($idTrajet);
        $capacite = $trajet->bus->capacite ?? 0;
        $placesReservees = Reservation::where('idTrajet', $idTrajet)
            ->whereIn('statut', ['en_attente', 'payee'])
            ->sum('nombrePlaces');

        $taux = $capacite > 0 ? round(($placesReservees / $capacite) * 100, 2) : 0;

        return response()->json([
            'trajet' => $idTrajet,
            'capacite' => $capacite,
            'places_reservees' => $placesReservees,
            'taux_remplissage' => $taux,
        ]);
    }

    // Nombre d'incidents par type
    public function incidentsParType(): JsonResponse
    {
        $data = Incident::select('type')
            ->selectRaw('count(*) as total')
            ->groupBy('type')
            ->get();

        return response()->json($data);
    }

    // Statistiques pour un chauffeur spécifique
    public function statistiquesChauffeur(Request $request, $id = null): JsonResponse
    {
        $user = $request->user();
        
        // Si un ID est fourni, vérifier que l'utilisateur peut accéder à ces statistiques
        if ($id) {
            // Un chauffeur ne peut voir que ses propres statistiques
            // Un admin peut voir toutes les statistiques
            if ($user->role === 'chauffeur' && $user->id != $id) {
                return response()->json([
                    'message' => 'Vous n\'avez pas accès à ces statistiques'
                ], 403);
            }
            $chauffeur = User::findOrFail($id);
        } else {
            // Si aucun ID n'est fourni, utiliser l'utilisateur authentifié
            $chauffeur = $user;
        }

        // Vérifier que c'est bien un chauffeur
        if ($chauffeur->role !== 'chauffeur') {
            return response()->json([
                'message' => 'L\'utilisateur spécifié n\'est pas un chauffeur'
            ], 400);
        }

        // Récupérer le bus du chauffeur
        $bus = Bus::where('idChauffeur', $chauffeur->id)->first();

        if (!$bus) {
            return response()->json([
                'chauffeur_id' => $chauffeur->id,
                'chauffeur_nom' => $chauffeur->nom_complet,
                'message' => 'Aucun bus assigné à ce chauffeur',
                'total_trajets' => 0,
                'trajets_actifs' => 0,
                'trajets_termines' => 0,
                'trajets_aujourd_hui' => 0,
                'total_reservations' => 0,
                'reservations_aujourd_hui' => 0,
                'revenue_total' => 0,
                'revenue_aujourd_hui' => 0,
                'total_incidents' => 0,
                'incidents_ouverts' => 0,
            ]);
        }

        // Récupérer tous les trajets du bus
        $trajets = Trajet::where('idBus', $bus->idBus)->get();
        $trajetIds = $trajets->pluck('idTrajet');

        // Statistiques des trajets
        $totalTrajets = $trajets->count();
        $trajetsActifs = $trajets->where('statut', 'actif')->count();
        $trajetsTermines = $trajets->where('statut', 'termine')->count();
        $trajetsAujourdHui = $trajets->where('dateDepart', today()->toDateString())->count();

        // Statistiques des réservations
        $reservations = Reservation::whereIn('idTrajet', $trajetIds)->get();
        $totalReservations = $reservations->count();
        $reservationsAujourdHui = Reservation::whereIn('idTrajet', $trajetIds)
            ->whereDate('dateReservation', today())
            ->count();

        // Revenus (basés sur les paiements des réservations)
        $paiements = Paiement::whereIn('idReservation', $reservations->pluck('idReservation'))->get();
        $revenueTotal = $paiements->where('statut', 'confirme')->sum('montant');
        $revenueAujourdHui = $paiements->where('statut', 'confirme')
            ->filter(function($paiement) {
                return $paiement->created_at->isToday();
            })
            ->sum('montant');

        // Statistiques des incidents (via les trajets du chauffeur et directement via idAgent)
        // Les incidents peuvent être liés aux trajets ou directement au chauffeur via idAgent
        $incidents = Incident::where(function($query) use ($trajetIds, $chauffeur) {
            $query->whereIn('idTrajet', $trajetIds)
                  ->orWhere('idAgent', $chauffeur->id);
        })->get();
        $totalIncidents = $incidents->count();
        $incidentsOuverts = $incidents->where('statut', 'ouvert')->count();

        // Taux de remplissage moyen
        $tauxRemplissageTotal = 0;
        $trajetsAvecReservations = 0;
        foreach ($trajets as $trajet) {
            $placesReservees = Reservation::where('idTrajet', $trajet->idTrajet)
                ->whereIn('statut', ['en_attente', 'payee', 'confirmee'])
                ->sum('nombrePlaces');
            $capacite = $bus->capacite ?? 0;
            if ($capacite > 0) {
                $taux = ($placesReservees / $capacite) * 100;
                $tauxRemplissageTotal += $taux;
                $trajetsAvecReservations++;
            }
        }
        $tauxRemplissageMoyen = $trajetsAvecReservations > 0 
            ? round($tauxRemplissageTotal / $trajetsAvecReservations, 2) 
            : 0;

        return response()->json([
            'chauffeur_id' => $chauffeur->id,
            'chauffeur_nom' => $chauffeur->nom_complet,
            'chauffeur_email' => $chauffeur->email,
            'bus' => [
                'idBus' => $bus->idBus,
                'immatriculation' => $bus->immatriculation,
                'capacite' => $bus->capacite,
                'statut' => $bus->statut,
            ],
            'trajets' => [
                'total' => $totalTrajets,
                'actifs' => $trajetsActifs,
                'termines' => $trajetsTermines,
                'aujourd_hui' => $trajetsAujourdHui,
            ],
            'reservations' => [
                'total' => $totalReservations,
                'aujourd_hui' => $reservationsAujourdHui,
            ],
            'revenue' => [
                'total' => round($revenueTotal, 2),
                'aujourd_hui' => round($revenueAujourdHui, 2),
            ],
            'incidents' => [
                'total' => $totalIncidents,
                'ouverts' => $incidentsOuverts,
            ],
            'performance' => [
                'taux_remplissage_moyen' => $tauxRemplissageMoyen,
            ],
        ]);
    }
}
