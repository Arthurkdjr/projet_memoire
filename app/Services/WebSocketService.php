<?php

namespace App\Services;

use Pusher\Pusher;
use Illuminate\Support\Facades\Log;

class WebSocketService
{
    protected $pusher;

    public function __construct()
    {
        $this->pusher = new Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            [
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'useTLS' => true
            ]
        );
    }

    /**
     * Diffuser une mise à jour de position
     */
    public function broadcastPositionUpdate($busId, $position)
    {
        try {
            $this->pusher->trigger(
                'bus-tracker',
                'position-updated',
                [
                    'bus_id' => $busId,
                    'position' => $position,
                    'timestamp' => now()->toDateTimeString()
                ]
            );
        } catch (\Exception $e) {
            Log::error('Erreur lors de la diffusion de la position: ' . $e->getMessage());
        }
    }

    /**
     * Diffuser une mise à jour de statut de paiement
     */
    public function broadcastPaiementStatus($paiementId, $status)
    {
        try {
            $this->pusher->trigger(
                'paiement-updates',
                'paiement-status-updated',
                [
                    'paiement_id' => $paiementId,
                    'status' => $status,
                    'timestamp' => now()->toDateTimeString()
                ]
            );
        } catch (\Exception $e) {
            Log::error('Erreur lors de la diffusion du statut de paiement: ' . $e->getMessage());
        }
    }

    /**
     * S'abonner aux mises à jour en temps réel
     */
    public function subscribeToChannel($channel, $event, $callback)
    {
        $this->pusher->subscribe($channel, $event, $callback);
    }
}
