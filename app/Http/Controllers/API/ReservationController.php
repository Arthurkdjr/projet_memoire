<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ReservationService;
use App\Services\PushNotificationService;
use App\Services\AgentHelperService;
use App\Http\Requests\ReservationRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Reservation;
use App\Models\Trajet;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    protected ReservationService $reservationService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        ReservationService $reservationService,
        PushNotificationService $pushNotificationService
    ) {
        $this->reservationService = $reservationService;
        $this->pushNotificationService = $pushNotificationService;
    }

    // Récupérer les réservations du voyageur connecté ou par trajet
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non authentifié'], 401);
        }

        $trajetId = $request->get('trajet_id');
        $perPage = $request->get('per_page', 15);
        
        // Si trajet_id est fourni, récupérer les réservations pour ce trajet
        if ($trajetId) {
            // Vérifier les autorisations
            $compagnieId = null;
            
            if ($user->role === 'agent') {
                // Pour les agents, récupérer leur compagnie
                $agent = AgentHelperService::getAgentFromUser($user);
                
                if (!$agent) {
                    return response()->json(['message' => 'Agent non trouvé'], 404);
                }
                
                if (!$agent->idCompagnie) {
                    return response()->json(['message' => 'Agent non assigné à une compagnie'], 403);
                }
                
                $compagnieId = $agent->idCompagnie;
                
                // Vérifier que le trajet appartient à la compagnie de l'agent
                $trajet = Trajet::find($trajetId);
                if (!$trajet) {
                    return response()->json(['message' => 'Trajet non trouvé'], 404);
                }
                
                if ($trajet->idCompagnie !== $compagnieId) {
                    return response()->json(['message' => 'Accès non autorisé à ce trajet'], 403);
                }
            } elseif ($user->role === 'voyageur') {
                // Les voyageurs ne peuvent voir que leurs propres réservations pour un trajet
                $reservations = Reservation::where('idTrajet', $trajetId)
                    ->where('idVoyageur', $user->id)
                    ->with(['trajet', 'trajet.bus', 'trajet.compagnie', 'agent'])
                    ->orderBy('dateReservation', 'desc')
                    ->get();
                    
                $page = $request->get('page', 1);
                $items = $reservations->forPage($page, $perPage)->values();
                $total = $reservations->count();
                
                return response()->json([
                    'current_page' => (int) $page,
                    'data' => $items,
                    'per_page' => (int) $perPage,
                    'total' => $total,
                    'last_page' => (int) ceil($total / $perPage),
                ], 200);
            }
            // Les admins peuvent voir toutes les réservations (compagnieId reste null)
            
            $reservations = $this->reservationService->getReservationsByTrajet($trajetId, $compagnieId);
        } else {
            // Comportement par défaut : récupérer les réservations
            if ($user->role === 'agent') {
                // Pour les agents, récupérer toutes les réservations de leur compagnie
                $agent = AgentHelperService::getAgentFromUser($user);
                
                if ($agent && $agent->idCompagnie) {
                    $reservations = Reservation::whereHas('trajet', function($q) use ($agent) {
                        $q->where('idCompagnie', $agent->idCompagnie);
                    })
                    ->with(['trajet', 'trajet.bus', 'trajet.compagnie', 'voyageur', 'agent'])
                    ->orderBy('dateReservation', 'desc')
                    ->get();
                } else {
                    // Agent sans compagnie : retourner ses propres réservations
                    $reservations = $this->reservationService->getReservationsByVoyageur($user->id);
                }
            } elseif ($user->role === 'admin') {
                // Les admins peuvent voir toutes les réservations
                $reservations = Reservation::with(['trajet', 'trajet.bus', 'trajet.compagnie', 'voyageur', 'agent'])
                    ->orderBy('dateReservation', 'desc')
                    ->get();
            } else {
                // Les voyageurs voient leurs propres réservations
                $reservations = $this->reservationService->getReservationsByVoyageur($user->id);
            }
        }
        
        // Si le service retourne une collection, paginer manuellement
        if ($reservations instanceof \Illuminate\Database\Eloquent\Collection) {
            $page = $request->get('page', 1);
            $items = $reservations->forPage($page, $perPage)->values();
            $total = $reservations->count();
            
            return response()->json([
                'current_page' => (int) $page,
                'data' => $items,
                'per_page' => (int) $perPage,
                'total' => $total,
                'last_page' => (int) ceil($total / $perPage),
            ], 200);
        }

        return response()->json($reservations, 200);
    }

    public function store(ReservationRequest $request): JsonResponse
    {
        // Utiliser l'utilisateur authentifié au lieu de prendre idVoyageur de la requête
        $user = Auth::user();
        if (!$user) {
            return response()->json(['message' => 'Utilisateur non authentifié'], 401);
        }

        $data = $request->validated();
        $trajet = Trajet::findOrFail($data['idTrajet']);

        // Vérifier que le bus existe
        if (!$trajet->bus) {
            return response()->json(['message' => 'Ce trajet n\'a pas de bus assigné.'], 400);
        }

        // Calculer le nombre de places déjà réservées
        $placesReservees = Reservation::where('idTrajet', $trajet->idTrajet)
            ->whereIn('statut', ['en_attente', 'confirmee', 'payee'])
            ->sum('nombrePlaces');

        // Capacité du bus
        $capacite = $trajet->bus->capacite ?? 0;

        if ($capacite === 0) {
            return response()->json(['message' => 'Le bus assigné à ce trajet n\'a pas de capacité définie.'], 400);
        }

        if ($placesReservees + $data['nombrePlaces'] > $capacite) {
            return response()->json(['message' => 'Plus assez de places disponibles sur ce trajet.'], 400);
        }

        // Générer un code unique
        do {
            $code = strtoupper(Str::random(8));
        } while (Reservation::where('code', $code)->exists());

        $reservation = Reservation::create([
            'idVoyageur' => $user->id, // Utiliser l'utilisateur authentifié
            'idTrajet' => $data['idTrajet'],
            'dateReservation' => $data['dateReservation'] ?? now(),
            'nombrePlaces' => $data['nombrePlaces'],
            'statut' => 'en_attente',
            'code' => $code,
        ]);

        // Log de sécurité pour la création de réservation
        Log::info('Réservation créée', [
            'user_id' => $user->id,
            'reservation_id' => $reservation->idReservation,
            'trajet_id' => $data['idTrajet'],
            'nombre_places' => $data['nombrePlaces'],
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Envoyer une notification push
        try {
            $this->pushNotificationService->notifyReservationCreated($user, $reservation);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de la notification push', [
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json($reservation->load(['trajet', 'trajet.bus', 'trajet.compagnie']), 201);
    }

    public function show($id)
    {
        $reservation = $this->reservationService->getReservationById($id);
        if (!$reservation) {
            return response()->json(['message' => 'Réservation non trouvée'], 404);
        }
        return response()->json($reservation, 200);
    }

    public function update(ReservationRequest $request, $id)
    {
        $reservation = $this->reservationService->updateReservation($id, $request->validated());
        if (!$reservation) {
            return response()->json(['message' => 'Réservation non trouvée'], 404);
        }
        return response()->json($reservation, 200);
    }

    public function destroy($id)
    {
        $deleted = $this->reservationService->deleteReservation($id);
        if (!$deleted) {
            return response()->json(['message' => 'Réservation non trouvée ou déjà supprimée'], 404);
        }
        return response()->json(['message' => 'Réservation supprimée avec succès'], 200);
    }

    // Mes réservations (pour l'utilisateur connecté)
    public function mesReservations(Request $request)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 15);
        
        $reservations = Reservation::where('idVoyageur', $user->id)
            ->with(['trajet', 'trajet.bus', 'trajet.compagnie'])
            ->orderBy('dateReservation', 'desc')
            ->paginate($perPage);
        
        return response()->json($reservations, 200);
    }

    // Annuler une réservation
    public function annuler(Request $request, $id)
    {
        $user = $request->user();
        $reservation = Reservation::with(['trajet'])->where('idReservation', $id)->first();
        
        if (!$reservation) {
            return response()->json(['message' => 'Réservation non trouvée'], 404);
        }

        // Vérifier si l'utilisateur est le voyageur ou un agent/admin
        $isVoyageur = $reservation->idVoyageur === $user->id;
        $isAgent = false;
        $agent = null;

        if ($user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            if ($agent && $agent->idCompagnie) {
                // Vérifier que la réservation appartient à un trajet de la compagnie de l'agent
                $isAgent = $reservation->trajet->idCompagnie === $agent->idCompagnie;
            } elseif ($agent) {
                // Si l'agent n'a pas de compagnie, vérifier qu'il est assigné à la réservation
                $isAgent = $reservation->idAgent === $agent->idAgent;
            }
        }

        if (!$isVoyageur && !$isAgent && $user->role !== 'admin') {
            Log::warning('Tentative d\'annulation de réservation non autorisée', [
                'user_id' => $user->id,
                'reservation_id' => $id,
                'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Accès non autorisé à cette réservation'], 403);
        }
        
        if (!in_array($reservation->statut, ['en_attente', 'confirmee'])) {
            return response()->json(['message' => 'Cette réservation ne peut plus être annulée'], 400);
        }
        
        // Si un agent annule, assigner son ID
        $data = ['statut' => 'annulee'];
        if ($isAgent && $agent) {
            $data['idAgent'] = $agent->idAgent;
        }
        
        $reservation->update($data);
        
        // Log de sécurité pour l'annulation
        Log::info('Réservation annulée', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'reservation_id' => $reservation->idReservation,
            'trajet_id' => $reservation->idTrajet,
            'ip' => $request->ip(),
        ]);
        
        return response()->json([
            'message' => 'Réservation annulée avec succès',
            'reservation' => $reservation->load(['trajet', 'agent', 'voyageur'])
        ], 200);
    }

    // Valider une réservation (pour Agent/Admin)
    public function valider(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'agent' && $user->role !== 'admin') {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $reservation = Reservation::with(['trajet'])->where('idReservation', $id)->first();
        
        if (!$reservation) {
            return response()->json(['message' => 'Réservation non trouvée'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à cette réservation
        if ($user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent) {
                return response()->json(['message' => 'Agent non trouvé'], 404);
            }

            if ($agent->idCompagnie) {
                // Vérifier que la réservation appartient à un trajet de la compagnie de l'agent
                if ($reservation->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à cette réservation'], 403);
                }
            }
            
            // Assigner l'agent à la réservation
            $reservation->idAgent = $agent->idAgent;
        }

        if ($reservation->statut === 'confirmee') {
            return response()->json(['message' => 'Cette réservation est déjà validée'], 400);
        }

        if ($reservation->statut === 'annulee') {
            return response()->json(['message' => 'Impossible de valider une réservation annulée'], 400);
        }

        $reservation->statut = 'confirmee';
        $reservation->save();

        // Log de sécurité
        Log::info('Réservation validée', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'reservation_id' => $reservation->idReservation,
            'trajet_id' => $reservation->idTrajet,
            'ip' => $request->ip(),
        ]);

        // Envoyer une notification push au voyageur
        try {
            $voyageur = $reservation->voyageur;
            if ($voyageur) {
                $this->pushNotificationService->notifyReservationConfirmed($voyageur, $reservation);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de la notification push', [
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Réservation validée avec succès',
            'reservation' => $reservation->load(['trajet', 'agent', 'voyageur'])
        ], 200);
    }
}
