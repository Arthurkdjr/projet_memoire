<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\PaiementService;
use App\Services\Payment\PaymentGatewayService;
use App\Services\PushNotificationService;
use App\Services\AgentHelperService;
use App\Http\Requests\PaiementRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Support\Str;

class PaiementController extends Controller
{
    protected PaiementService $paiementService;
    protected PaymentGatewayService $paymentGatewayService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        PaiementService $paiementService,
        PaymentGatewayService $paymentGatewayService,
        PushNotificationService $pushNotificationService
    ) {
        $this->paiementService = $paiementService;
        $this->paymentGatewayService = $paymentGatewayService;
        $this->pushNotificationService = $pushNotificationService;
    }

    // Liste de tous les paiements
    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = $request->get('per_page', 15);
        
        // Construire la requête de base
        $query = Paiement::with(['reservation.trajet', 'reservation.voyageur', 'agent']);
        
        // Si l'utilisateur est un agent, filtrer par compagnie
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if ($agent && $agent->idCompagnie) {
                // Filtrer les paiements dont les réservations appartiennent à des trajets de la compagnie
                $query->whereHas('reservation.trajet', function($q) use ($agent) {
                    $q->where('idCompagnie', $agent->idCompagnie);
                });
            }
        }
        
        $paiements = $query->orderBy('datePaiement', 'desc')->get();
        
        // Paginer manuellement
        $page = $request->get('page', 1);
        $items = $paiements->forPage($page, $perPage)->values();
        $total = $paiements->count();
        
        $response = [
            'current_page' => (int) $page,
            'data' => $items,
            'per_page' => (int) $perPage,
            'total' => $total,
            'last_page' => (int) ceil($total / $perPage),
        ];
        
        // Ajouter un message informatif pour les agents
        if ($user && $user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            if (!$agent) {
                $response['message'] = 'Agent non trouvé. Affichage de tous les paiements.';
            } elseif (!$agent->idCompagnie) {
                $response['message'] = 'Aucune compagnie assignée. Affichage de tous les paiements.';
            } else {
                $response['message'] = 'Paiements de la compagnie ' . $agent->idCompagnie;
            }
        }
        
        return response()->json($response, 200);
    }

    // Création d'un paiement
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'idReservation' => 'required|exists:reservations,idReservation',
            'montant' => 'required|numeric|min:0',
            'modePaiement' => 'required|string|max:50',
        ]);

        $reservation = Reservation::findOrFail($request->idReservation);

        if ($reservation->statut === 'payee') {
            return response()->json(['message' => 'Cette réservation est déjà payée.'], 400);
        }

        $paiement = Paiement::create([
            'idReservation' => $reservation->idReservation,
            'montant' => $request->montant,
            'modePaiement' => $request->modePaiement,
            'datePaiement' => now(),
        ]);

        // Mettre à jour la réservation
        $reservation->update(['statut' => 'payee']);

        // Log de sécurité pour la création de paiement
        Log::info('Paiement créé', [
            'user_id' => Auth::id(),
            'paiement_id' => $paiement->idPaiement,
            'reservation_id' => $reservation->idReservation,
            'montant' => $request->montant,
            'mode_paiement' => $request->modePaiement,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Envoyer une notification push
        try {
            $user = Auth::user();
            if ($user) {
                $this->pushNotificationService->notifyPaymentConfirmed($user, $paiement);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de la notification push', [
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json($paiement, 201);
    }

    // Afficher un paiement par ID
    public function show($id)
    {
        $paiement = $this->paiementService->getPaiementById($id);
        if (!$paiement) {
            return response()->json(['message' => 'Paiement non trouvé'], 404);
        }
        return response()->json($paiement, 200);
    }

    // Mise à jour d'un paiement
    public function update(PaiementRequest $request, $id)
    {
        $paiement = $this->paiementService->updatePaiement($id, $request->validated());
        if (!$paiement) {
            return response()->json(['message' => 'Paiement non trouvé'], 404);
        }
        return response()->json($paiement, 200);
    }

    // Suppression d'un paiement
    public function destroy($id)
    {
        $deleted = $this->paiementService->deletePaiement($id);
        if (!$deleted) {
            return response()->json(['message' => 'Paiement non trouvé ou déjà supprimé'], 404);
        }
        return response()->json(['message' => 'Paiement supprimé avec succès'], 200);
    }

    // Mes paiements (pour l'utilisateur connecté)
    public function mesPaiements(Request $request)
    {
        $user = $request->user();
        $paiements = Paiement::whereHas('reservation', function($query) use ($user) {
            $query->where('idVoyageur', $user->id);
        })->with(['reservation.trajet'])
        ->orderBy('datePaiement', 'desc')
        ->get();

        return response()->json($paiements, 200);
    }

    // Initier un paiement mobile
    public function initierPaiementMobile(Request $request): JsonResponse
    {
        $request->validate([
            'idReservation' => 'required|exists:reservations,idReservation',
            'operateur' => 'required|in:airtel_money,moov_money,orange_money,flutterwave',
            'telephone' => 'required|string|max:20',
            'email' => 'nullable|email',
        ]);

        $reservation = Reservation::findOrFail($request->idReservation);

        if ($reservation->statut === 'payee') {
            return response()->json(['message' => 'Cette réservation est déjà payée.'], 400);
        }

        // Calculer le montant total de la réservation (trajet + bagages)
        $montantTotal = $reservation->montant_total;

        // Créer d'abord le paiement en base
        $paiement = Paiement::create([
            'idReservation' => $reservation->idReservation,
            'montant' => $montantTotal,
            'devise' => 'XAF',
            'modePaiement' => $request->operateur,
            'statut' => 'en_attente',
            'operateur_mobile' => $request->operateur,
            'numero_telephone' => $request->telephone,
            'datePaiement' => now(),
        ]);

        try {
            $user = $request->user();
            $resultat = $this->paymentGatewayService->initierPaiement($request->operateur, [
                'paiement_id' => $paiement->idPaiement,
                'reservation_id' => $reservation->idReservation,
                'telephone' => $request->telephone,
                'email' => $request->email ?? $user->email ?? null,
                'nom' => $user->nom_complet ?? $user->prenom . ' ' . $user->nom ?? 'Client',
                'montant' => $montantTotal,
                'description' => 'Paiement réservation #' . $reservation->idReservation,
            ]);

            if (!$resultat['success']) {
                // Marquer le paiement comme échoué
                $paiement->update([
                    'statut' => 'echoue',
                    'donnees_api' => $resultat
                ]);

                return response()->json([
                    'message' => 'Échec de l\'initiation du paiement',
                    'error' => $resultat['error'] ?? 'Erreur inconnue'
                ], 400);
            }

            // Mettre à jour le paiement avec les informations de la passerelle
            $paiement->update([
                'reference' => $resultat['reference'],
                'donnees_api' => $resultat['data'] ?? null,
            ]);

            return response()->json([
                'message' => 'Paiement initié avec succès',
                'paiement' => $paiement,
                'payment_link' => $resultat['payment_link'] ?? null,
                'transaction_id' => $resultat['transaction_id'] ?? null,
                'reference' => $resultat['reference'],
                'details' => $resultat
            ]);

        } catch (\Exception $e) {
            $paiement->update([
                'statut' => 'echoue',
                'donnees_api' => ['error' => $e->getMessage()]
            ]);

            return response()->json([
                'message' => 'Erreur lors de l\'initiation du paiement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Vérifier le statut d'un paiement
    public function verifierPaiement(Request $request, $id): JsonResponse
    {
        $request->validate([
            'operateur' => 'required|in:airtel_money,moov_money,orange_money,flutterwave',
        ]);

        $paiement = Paiement::where('idPaiement', $id)->firstOrFail();

        try {
            $resultat = $this->paymentGatewayService->verifierPaiement(
                $request->operateur,
                $paiement->donnees_api['transaction_id'] ?? $paiement->reference
            );

            if ($resultat['success']) {
                // Mettre à jour le statut du paiement
                $nouveauStatut = $this->mapperStatutPasserelle($request->operateur, $resultat['status']);
                $paiement->update([
                    'statut' => $nouveauStatut,
                    'donnees_api' => array_merge($paiement->donnees_api ?? [], $resultat)
                ]);

                // Si le paiement est confirmé, mettre à jour la réservation
                if ($nouveauStatut === 'confirme') {
                    $paiement->reservation->update(['statut' => 'payee']);
                }
            }

            return response()->json([
                'message' => 'Vérification du paiement effectuée',
                'statut' => $resultat['status'],
                'details' => $resultat
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la vérification du paiement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Rembourser un paiement
    public function rembourserPaiement(Request $request, $id): JsonResponse
    {
        $request->validate([
            'motif' => 'required|string|max:255',
            'montant' => 'nullable|numeric|min:0',
        ]);

        $paiement = Paiement::where('idPaiement', $id)->firstOrFail();

        if (!$paiement->peutEtreRembourse()) {
            return response()->json([
                'message' => 'Ce paiement ne peut pas être remboursé'
            ], 400);
        }

        try {
            $resultat = $this->paymentGatewayService->rembourserPaiement(
                $paiement->operateur_mobile,
                $paiement->donnees_api['transaction_id'] ?? $paiement->reference,
                $request->montant ?? $paiement->montant
            );

            if ($resultat['success']) {
                $paiement->update([
                    'est_rembourse' => true,
                    'date_remboursement' => now(),
                    'motif_remboursement' => $request->motif,
                    'donnees_api' => array_merge($paiement->donnees_api ?? [], [
                        'remboursement' => $resultat
                    ])
                ]);

                // Mettre à jour la réservation
                $paiement->reservation->update(['statut' => 'annulee']);
            }

            return response()->json([
                'message' => $resultat['success'] ? 'Remboursement effectué avec succès' : 'Échec du remboursement',
                'details' => $resultat
            ], $resultat['success'] ? 200 : 400);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors du remboursement',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Webhook pour Airtel Money
    public function webhookAirtelMoney(Request $request): JsonResponse
    {
        $donnees = $request->all();

        $resultat = $this->paymentGatewayService->traiterWebhook('airtel_money', $donnees);

        if (isset($resultat['error'])) {
            return response()->json(['error' => $resultat['error']], 400);
        }

        return response()->json(['status' => 'success']);
    }

    // Webhook pour Moov Money
    public function webhookMoovMoney(Request $request): JsonResponse
    {
        $donnees = $request->all();

        $resultat = $this->paymentGatewayService->traiterWebhook('moov_money', $donnees);

        return response()->json(['status' => 'success']);
    }

    // Webhook pour Orange Money
    public function webhookOrangeMoney(Request $request): JsonResponse
    {
        $donnees = $request->all();

        $resultat = $this->paymentGatewayService->traiterWebhook('orange_money', $donnees);

        return response()->json(['status' => 'success']);
    }

    // Webhook pour Flutterwave
    public function webhookFlutterwave(Request $request): JsonResponse
    {
        $donnees = $request->all();

        $resultat = $this->paymentGatewayService->traiterWebhook('flutterwave', $donnees);

        if (isset($resultat['error'])) {
            return response()->json(['error' => $resultat['error']], 400);
        }

        return response()->json(['status' => 'success']);
    }

    // Callback de succès pour les paiements
    public function success(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Paiement traité avec succès',
            'reference' => $request->get('reference'),
            'transaction_id' => $request->get('transaction_id')
        ]);
    }

    // Callback d'annulation pour les paiements
    public function cancel(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Paiement annulé',
            'reference' => $request->get('reference')
        ]);
    }

    // Valider un paiement (pour Agent/Admin)
    public function valider(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'agent' && $user->role !== 'admin') {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $paiement = Paiement::with(['reservation.trajet'])->where('idPaiement', $id)->first();
        
        if (!$paiement) {
            return response()->json(['message' => 'Paiement non trouvé'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à ce paiement
        if ($user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent) {
                return response()->json(['message' => 'Agent non trouvé'], 404);
            }

            if ($agent->idCompagnie && $paiement->reservation->trajet) {
                // Vérifier que le paiement appartient à une réservation d'un trajet de la compagnie de l'agent
                if ($paiement->reservation->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à ce paiement'], 403);
                }
            }
            
            // Assigner l'agent au paiement
            $paiement->idAgent = $agent->idAgent;
        }

        if ($paiement->statut === 'confirme') {
            return response()->json(['message' => 'Ce paiement est déjà validé'], 400);
        }

        if ($paiement->statut === 'echoue') {
            return response()->json(['message' => 'Impossible de valider un paiement échoué'], 400);
        }

        $paiement->statut = 'confirme';
        $paiement->save();

        // Mettre à jour la réservation si nécessaire
        if ($paiement->reservation && $paiement->reservation->statut !== 'payee') {
            $paiement->reservation->update(['statut' => 'payee']);
        }

        // Log de sécurité
        Log::info('Paiement validé', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'paiement_id' => $paiement->idPaiement,
            'reservation_id' => $paiement->idReservation,
            'montant' => $paiement->montant,
            'ip' => $request->ip(),
        ]);

        // Envoyer une notification push au voyageur
        try {
            $voyageur = $paiement->reservation->voyageur ?? null;
            if ($voyageur) {
                $this->pushNotificationService->notifyPaymentConfirmed($voyageur, $paiement);
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de la notification push', [
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Paiement validé avec succès',
            'paiement' => $paiement->load(['reservation', 'agent'])
        ], 200);
    }

    // Annuler un paiement (pour Agent/Admin)
    public function annuler(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'agent' && $user->role !== 'admin') {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $paiement = Paiement::with(['reservation.trajet'])->where('idPaiement', $id)->first();
        
        if (!$paiement) {
            return response()->json(['message' => 'Paiement non trouvé'], 404);
        }

        // Si l'utilisateur est un agent, vérifier qu'il a accès à ce paiement
        if ($user->role === 'agent') {
            $agent = AgentHelperService::getAgentFromUser($user);
            
            if (!$agent) {
                return response()->json(['message' => 'Agent non trouvé'], 404);
            }

            if ($agent->idCompagnie && $paiement->reservation->trajet) {
                // Vérifier que le paiement appartient à une réservation d'un trajet de la compagnie de l'agent
                if ($paiement->reservation->trajet->idCompagnie !== $agent->idCompagnie) {
                    return response()->json(['message' => 'Accès non autorisé à ce paiement'], 403);
                }
            }
            
            // Assigner l'agent au paiement
            $paiement->idAgent = $agent->idAgent;
        }

        if ($paiement->statut === 'echoue') {
            return response()->json(['message' => 'Ce paiement est déjà annulé/échoué'], 400);
        }

        $paiement->statut = 'echoue';
        $paiement->save();

        // Mettre à jour la réservation si nécessaire
        if ($paiement->reservation && $paiement->reservation->statut === 'payee') {
            $paiement->reservation->update(['statut' => 'confirmee']);
        }

        // Log de sécurité
        Log::info('Paiement annulé', [
            'user_id' => $user->id,
            'user_role' => $user->role,
            'paiement_id' => $paiement->idPaiement,
            'reservation_id' => $paiement->idReservation,
            'montant' => $paiement->montant,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Paiement annulé avec succès',
            'paiement' => $paiement->load(['reservation', 'agent'])
        ], 200);
    }

    // Mapper le statut de la passerelle vers notre système
    private function mapperStatutPasserelle(string $operateur, string $statutExterne): string
    {
        $mappings = [
            'airtel_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'moov_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'orange_money' => [
                'success' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
            'flutterwave' => [
                'successful' => 'confirme',
                'failed' => 'echoue',
                'pending' => 'en_attente',
            ],
        ];

        return $mappings[$operateur][strtolower($statutExterne)] ?? 'en_attente';
    }
}
