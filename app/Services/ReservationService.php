<?php

namespace App\Services;

use App\Models\User;
use App\Models\Agent;
use App\Models\Trajet;
use App\Models\Reservation;
use App\Models\Paiement;
use App\Models\Incident;
use App\Models\Notification;
use Illuminate\Support\Facades\Hash;


class ReservationService
{
    public function createReservation(array $data): Reservation
    {
        return Reservation::create($data);
    }

    public function getReservationById(int $id): ?Reservation
    {
        return Reservation::where('idReservation', $id)->first();
    }

    public function updateReservation(int $id, array $data): ?Reservation
    {
        $reservation = Reservation::where('idReservation', $id)->first();
        if ($reservation) {
            $reservation->update($data);
        }
        return $reservation;
    }

    public function deleteReservation(int $id): bool
    {
        $reservation = Reservation::where('idReservation', $id)->first();
        if ($reservation) {
            return $reservation->delete();
        }
        return false;
    }

    public function getReservationsByVoyageur(int $voyageurId)
    {
        return Reservation::where('idVoyageur', $voyageurId)->with(['trajet'])->get();
    }

    /**
     * Récupérer les réservations par trajet
     * 
     * @param int $trajetId
     * @param int|null $compagnieId Filtrer par compagnie (pour les agents)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getReservationsByTrajet(int $trajetId, ?int $compagnieId = null)
    {
        $query = Reservation::where('idTrajet', $trajetId)
            ->with(['trajet', 'trajet.bus', 'trajet.compagnie', 'voyageur', 'agent']);

        // Si un ID de compagnie est fourni, filtrer par compagnie
        if ($compagnieId !== null) {
            $query->whereHas('trajet', function ($q) use ($compagnieId) {
                $q->where('idCompagnie', $compagnieId);
            });
        }

        return $query->orderBy('dateReservation', 'desc')->get();
    }
}
