<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\TrajetService;
use App\Services\PushNotificationService;
use App\Http\Requests\TrajetRequest;
use Illuminate\Http\Request;
use App\Services\AgentHelperService;
use Illuminate\Support\Facades\Cache;

class TrajetController extends Controller
{
    protected TrajetService $trajetService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        TrajetService $trajetService,
        PushNotificationService $pushNotificationService
    ) {
        $this->trajetService = $trajetService;
        $this->pushNotificationService = $pushNotificationService;
    }

    // Liste de tous les trajets
    public function index(Request $request)
    {
        $user = $request->user();
        
        // Pour les admins, augmenter le nombre de résultats par page ou retourner tous les résultats
        $perPage = $request->get('per_page');
        if (!$perPage) {
            $perPage = ($user && $user->role === 'admin') ? 100 : 15;
        }
        
        $query = \App\Models\Trajet::query();
        
        // Si l'utilisateur est un agent, filtrer par sa compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent) {
                return response()->json([
                    'message' => 'Agent non trouvé pour cet utilisateur. Veuillez contacter l\'administrateur.',
                    'data' => []
                ], 404);
            }
            
            if ($agent->idCompagnie) {
                $query->where('idCompagnie', $agent->idCompagnie);
            } else {
                return response()->json([
                    'message' => 'Aucune compagnie assignée à cet agent. Veuillez contacter l\'administrateur.',
                    'data' => []
                ], 403);
            }
        }
        
        $trajets = $query->with(['bus', 'compagnie', 'agent'])
            ->orderBy('dateDepart', 'desc')
            ->paginate($perPage);
        
        return response()->json($trajets, 200);
    }

    // Création d'un trajet
    public function store(TrajetRequest $request)
    {
        $user = $request->user();
        
        // Si l'utilisateur est un agent, vérifier qu'il a une compagnie assignée
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent) {
                return response()->json([
                    'message' => 'Agent non trouvé pour cet utilisateur. Veuillez contacter l\'administrateur.',
                ], 404);
            }
            
            if (!$agent->idCompagnie) {
                return response()->json([
                    'message' => 'Aucune compagnie assignée à cet agent. Veuillez contacter l\'administrateur.',
                ], 403);
            }
            
            // Assigner automatiquement l'agent et la compagnie
            $request->merge([
                'idAgent' => $agent->idAgent,
                'idCompagnie' => $agent->idCompagnie,
            ]);
        }
        
        $trajet = $this->trajetService->createTrajet($request->validated());
        
        // Invalider le cache des trajets disponibles
        Cache::flush(); // Ou mieux: invalider seulement les clés de trajets disponibles
        
        return response()->json($trajet->load(['bus', 'compagnie', 'agent']), 201);
    }

    // Afficher un trajet par ID
    public function show($id)
    {
        $trajet = $this->trajetService->getTrajetById($id);
        if (!$trajet) {
            return response()->json(['message' => 'Trajet non trouvé'], 404);
        }
        return response()->json($trajet, 200);
    }

    // Mise à jour d'un trajet
    public function update(TrajetRequest $request, $id)
    {
        $user = $request->user();
        $trajet = $this->trajetService->getTrajetById($id);
        
        if (!$trajet) {
            return response()->json(['message' => 'Trajet non trouvé'], 404);
        }
        
        // Si l'utilisateur est un agent, vérifier qu'il peut modifier ce trajet
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent || !$agent->idCompagnie) {
                return response()->json([
                    'message' => 'Aucune compagnie assignée à cet agent. Veuillez contacter l\'administrateur.',
                ], 403);
            }
            
            // Vérifier que le trajet appartient à la compagnie de l'agent
            if ($trajet->idCompagnie != $agent->idCompagnie) {
                return response()->json([
                    'message' => 'Vous ne pouvez modifier que les trajets de votre compagnie.',
                ], 403);
            }
            
            // Empêcher de changer la compagnie
            $data = $request->validated();
            unset($data['idCompagnie'], $data['idAgent']);
            $request->merge($data);
        }
        
        $trajet = $this->trajetService->updateTrajet($id, $request->validated());
        
        // Invalider le cache des trajets disponibles
        Cache::flush();
        
        return response()->json($trajet->load(['bus', 'compagnie', 'agent']), 200);
    }

    // Suppression d'un trajet
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $trajet = $this->trajetService->getTrajetById($id);
        
        if (!$trajet) {
            return response()->json(['message' => 'Trajet non trouvé'], 404);
        }
        
        // Si l'utilisateur est un agent, vérifier qu'il peut supprimer ce trajet
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent || !$agent->idCompagnie || $trajet->idCompagnie != $agent->idCompagnie) {
                return response()->json([
                    'message' => 'Vous ne pouvez supprimer que les trajets de votre compagnie.',
                ], 403);
            }
        }
        
        $deleted = $this->trajetService->deleteTrajet($id);
        if (!$deleted) {
            return response()->json(['message' => 'Erreur lors de la suppression'], 500);
        }
        
        // Invalider le cache des trajets disponibles
        Cache::flush();
        
        return response()->json(['message' => 'Trajet supprimé avec succès'], 200);
    }

    // Recherche de trajets
    public function search(Request $request)
    {
        $query = \App\Models\Trajet::query();

        // Filtres de recherche (corrigé les noms de colonnes)
        if ($request->has('ville_depart')) {
            $query->where('villeDepart', 'like', '%' . $request->ville_depart . '%');
        }

        if ($request->has('ville_arrivee')) {
            $query->where('villeArrivee', 'like', '%' . $request->ville_arrivee . '%');
        }

        if ($request->has('date_depart')) {
            $query->whereDate('dateDepart', $request->date_depart);
        }

        if ($request->has('type_trajet')) {
            $query->where('type_trajet', $request->type_trajet);
        }

        if ($request->has('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }

        $trajets = $query->with(['bus', 'compagnie', 'agent'])
            ->orderBy('dateDepart', 'desc')
            ->paginate(15);
        
        return response()->json($trajets, 200);
    }

    // Trajets disponibles
    public function disponibles(Request $request)
    {
        // Créer une clé de cache basée sur les paramètres de la requête
        $cacheKey = 'trajets_disponibles_' . md5(json_encode($request->all()));
        
        // Récupérer depuis le cache ou exécuter la requête
        return Cache::remember($cacheKey, 300, function () use ($request) {
            $query = \App\Models\Trajet::where('statut', 'actif')
                ->whereDate('dateDepart', '>=', now()->startOfDay()->toDateString())
                ->whereNotNull('idBus'); // S'assurer que le trajet a un bus
        
        // Filtres optionnels
        if ($request->has('ville_depart')) {
            $query->where('villeDepart', 'like', '%' . $request->ville_depart . '%');
        }
        
        if ($request->has('ville_arrivee')) {
            $query->where('villeArrivee', 'like', '%' . $request->ville_arrivee . '%');
        }
        
        if ($request->has('date_depart')) {
            $query->whereDate('dateDepart', $request->date_depart);
        }
        
        if ($request->has('type_trajet')) {
            $query->where('type_trajet', $request->type_trajet);
        }
        
        if ($request->has('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }
        
        $trajets = $query->with(['bus', 'compagnie', 'arrets', 'horaires', 'reservations'])
            ->orderBy('dateDepart', 'asc')
            ->orderBy('heureDepart', 'asc')
            ->get();
        
        // Enrichir avec des informations calculées et filtrer les trajets complets
        $trajetsEnrichis = $trajets->map(function($trajet) {
            $placesReservees = $trajet->reservations()
                ->whereIn('statut', ['en_attente', 'confirmee', 'payee'])
                ->sum('nombrePlaces');
            
            $capacite = $trajet->bus ? $trajet->bus->capacite : 0;
            $placesDisponibles = max(0, $capacite - $placesReservees);
            $tauxRemplissage = $capacite > 0 ? round(($placesReservees / $capacite) * 100, 2) : 0;
            
            // Retourner null si le trajet est complet ou n'a pas de bus/capacité (filtré ensuite)
            if ($placesDisponibles <= 0 || $capacite === 0) {
                return null;
            }
            
            return [
                'idTrajet' => $trajet->idTrajet,
                'villeDepart' => $trajet->villeDepart,
                'villeArrivee' => $trajet->villeArrivee,
                'dateDepart' => $trajet->dateDepart,
                'heureDepart' => $trajet->heureDepart,
                'prix' => (float) $trajet->prix,
                'prix_formate' => $trajet->prix_formate,
                'type_trajet' => $trajet->type_trajet,
                'duree_estimee' => $trajet->duree_estimee,
                'duree_formatee' => $trajet->duree_formatee,
                'distance_km' => $trajet->distance_km ? (float) $trajet->distance_km : null,
                'statut' => $trajet->statut,
                'statut_formate' => $trajet->statut_formate,
                'places_disponibles' => $placesDisponibles,
                'places_reservees' => $placesReservees,
                'capacite_totale' => $capacite,
                'taux_remplissage' => $tauxRemplissage,
                'disponible' => true, // Toujours true car on filtre les complets
                'compagnie' => $trajet->compagnie ? [
                    'idCompagnie' => $trajet->compagnie->idCompagnie,
                    'nom' => $trajet->compagnie->nom,
                    'telephone' => $trajet->compagnie->telephone,
                    'email' => $trajet->compagnie->email,
                ] : null,
                'bus' => $trajet->bus ? [
                    'idBus' => $trajet->bus->idBus,
                    'immatriculation' => $trajet->bus->immatriculation,
                    'capacite' => $trajet->bus->capacite,
                    'type_bus' => $trajet->bus->type_bus,
                    'marque' => $trajet->bus->marque,
                    'modele' => $trajet->bus->modele,
                ] : null,
                'arrets' => $trajet->arrets->map(function($arret) {
                    return [
                        'id' => $arret->id,
                        'nom' => $arret->nom,
                        'ordre' => $arret->ordre,
                        'horaire' => $arret->horaire,
                    ];
                }),
                'horaires' => $trajet->horaires->map(function($horaire) {
                    return [
                        'idHoraire' => $horaire->idHoraire,
                        'heure_depart' => $horaire->heure_depart,
                        'heure_arrivee_prevue' => $horaire->heure_arrivee_prevue,
                        'jours_semaine' => $horaire->jours_semaine,
                    ];
                }),
            ];
        })->filter(); // Retirer les valeurs null (trajets complets)
        
            return response()->json([
                'success' => true,
                'data' => $trajetsEnrichis->values(), // Réindexer le tableau
                'total' => $trajetsEnrichis->count(),
            ], 200);
        });
    }

    public function trajetsChauffeur(Request $request)
    {
        $user = $request->user();
        // Le chauffeur est lié via Bus, donc on doit chercher les trajets dont le bus a ce chauffeur
        $trajets = \App\Models\Trajet::whereHas('bus', function($query) use ($user) {
            $query->where('idChauffeur', $user->id);
        })->with(['bus', 'compagnie', 'agent'])->get();
        return response()->json($trajets);
    }

    public function updateStatut(Request $request, $id)
    {
        $request->validate([
            'statut' => 'required|in:actif,annule,termine,en_cours',
        ]);
        
        $trajet = \App\Models\Trajet::where('idTrajet', $id)->firstOrFail();
        $trajet->statut = $request->statut;
        $trajet->save();
        
        // Envoyer des notifications push aux voyageurs ayant des réservations sur ce trajet
        try {
            $reservations = \App\Models\Reservation::where('idTrajet', $trajet->idTrajet)
                ->whereIn('statut', ['en_attente', 'confirmee'])
                ->with('voyageur')
                ->get();
            
            foreach ($reservations as $reservation) {
                if ($reservation->voyageur) {
                    $this->pushNotificationService->notifyTrajetStatusUpdated(
                        $reservation->voyageur,
                        $trajet,
                        $request->statut
                    );
                }
            }
            
            // Notifier le chauffeur si le trajet lui est assigné
            if ($trajet->bus && $trajet->bus->chauffeur) {
                $this->pushNotificationService->notifyTrajetStatusUpdated(
                    $trajet->bus->chauffeur,
                    $trajet,
                    $request->statut
                );
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi des notifications push', [
                'error' => $e->getMessage(),
            ]);
        }
        
        return response()->json($trajet->load(['bus', 'compagnie', 'agent']));
    }
}
