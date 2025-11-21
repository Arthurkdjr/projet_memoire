<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class PushNotificationService
{
    protected $fcmServerKey;
    protected $fcmUrl = 'https://fcm.googleapis.com/fcm/send';

    public function __construct()
    {
        $this->fcmServerKey = config('services.fcm.server_key');
    }

    /**
     * Envoyer une notification push à un utilisateur spécifique
     *
     * @param User|int $user Utilisateur ou ID utilisateur
     * @param string $title Titre de la notification
     * @param string $body Corps de la notification
     * @param array $data Données supplémentaires (optionnel)
     * @return bool
     */
    public function sendToUser($user, string $title, string $body, array $data = []): bool
    {
        if (is_int($user)) {
            $user = User::find($user);
        }

        if (!$user || !$user->fcm_token) {
            Log::warning('Tentative d\'envoi de notification push sans token FCM', [
                'user_id' => $user?->id,
            ]);
            return false;
        }

        return $this->sendNotification($user->fcm_token, $title, $body, $data);
    }

    /**
     * Envoyer une notification push à plusieurs utilisateurs
     *
     * @param array $userIds IDs des utilisateurs
     * @param string $title Titre de la notification
     * @param string $body Corps de la notification
     * @param array $data Données supplémentaires (optionnel)
     * @return array Résultats par utilisateur
     */
    public function sendToUsers(array $userIds, string $title, string $body, array $data = []): array
    {
        $users = User::whereIn('id', $userIds)
            ->whereNotNull('fcm_token')
            ->get();

        $results = [];

        foreach ($users as $user) {
            $results[$user->id] = $this->sendNotification($user->fcm_token, $title, $body, $data);
        }

        return $results;
    }

    /**
     * Envoyer une notification push via FCM
     *
     * @param string $token Token FCM
     * @param string $title Titre de la notification
     * @param string $body Corps de la notification
     * @param array $data Données supplémentaires
     * @return bool
     */
    protected function sendNotification(string $token, string $title, string $body, array $data = []): bool
    {
        if (!$this->fcmServerKey) {
            Log::error('FCM Server Key non configuré');
            return false;
        }

        $payload = [
            'to' => $token,
            'notification' => [
                'title' => $title,
                'body' => $body,
                'sound' => 'default',
            ],
            'data' => array_merge($data, [
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ]),
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->fcmServerKey,
                'Content-Type' => 'application/json',
            ])->post($this->fcmUrl, $payload);

            if ($response->successful()) {
                $responseData = $response->json();
                
                if (isset($responseData['success']) && $responseData['success'] == 1) {
                    Log::info('Notification push envoyée avec succès', [
                        'token' => substr($token, 0, 20) . '...',
                    ]);
                    return true;
                } else {
                    Log::warning('Échec de l\'envoi de notification push', [
                        'response' => $responseData,
                    ]);
                    return false;
                }
            } else {
                Log::error('Erreur HTTP lors de l\'envoi de notification push', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Exception lors de l\'envoi de notification push', [
                'message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Envoyer une notification de nouvelle réservation
     */
    public function notifyReservationCreated(User $user, $reservation): bool
    {
        return $this->sendToUser(
            $user,
            'Réservation confirmée',
            "Votre réservation #{$reservation->code} a été créée avec succès.",
            [
                'type' => 'reservation_created',
                'reservation_id' => $reservation->idReservation,
            ]
        );
    }

    /**
     * Envoyer une notification de réservation validée par un agent
     */
    public function notifyReservationConfirmed(User $user, $reservation): bool
    {
        return $this->sendToUser(
            $user,
            'Réservation validée',
            "Votre réservation #{$reservation->code} a été validée par un agent.",
            [
                'type' => 'reservation_confirmed',
                'reservation_id' => $reservation->idReservation,
            ]
        );
    }

    /**
     * Envoyer une notification de paiement confirmé
     */
    public function notifyPaymentConfirmed(User $user, $paiement): bool
    {
        return $this->sendToUser(
            $user,
            'Paiement confirmé',
            "Votre paiement de " . number_format($paiement->montant, 0, ',', ' ') . " XAF a été confirmé.",
            [
                'type' => 'payment_confirmed',
                'paiement_id' => $paiement->idPaiement,
                'reservation_id' => $paiement->idReservation,
            ]
        );
    }

    /**
     * Envoyer une notification de trajet assigné (chauffeur)
     */
    public function notifyTrajetAssigned(User $user, $trajet): bool
    {
        return $this->sendToUser(
            $user,
            'Nouveau trajet assigné',
            "Vous avez un nouveau trajet : {$trajet->villeDepart} → {$trajet->villeArrivee} le {$trajet->dateDepart}.",
            [
                'type' => 'trajet_assigned',
                'trajet_id' => $trajet->idTrajet,
            ]
        );
    }

    /**
     * Envoyer une notification de statut de trajet mis à jour
     */
    public function notifyTrajetStatusUpdated(User $user, $trajet, string $status): bool
    {
        $statusMessages = [
            'en_cours' => 'Votre trajet a commencé.',
            'termine' => 'Votre trajet est terminé.',
            'annule' => 'Votre trajet a été annulé.',
        ];

        $message = $statusMessages[$status] ?? 'Le statut de votre trajet a été mis à jour.';

        return $this->sendToUser(
            $user,
            'Statut du trajet mis à jour',
            $message,
            [
                'type' => 'trajet_status_updated',
                'trajet_id' => $trajet->idTrajet,
                'status' => $status,
            ]
        );
    }

    /**
     * Envoyer une notification de position du bus mise à jour
     */
    public function notifyBusPositionUpdated(array $userIds, $bus, $position): array
    {
        return $this->sendToUsers(
            $userIds,
            'Position du bus mise à jour',
            "Le bus {$bus->immatriculation} a mis à jour sa position.",
            [
                'type' => 'bus_position_updated',
                'bus_id' => $bus->idBus,
                'latitude' => $position['latitude'],
                'longitude' => $position['longitude'],
            ]
        );
    }
}

