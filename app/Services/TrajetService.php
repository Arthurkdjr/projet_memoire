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


class TrajetService
{
    public function createTrajet(array $data): Trajet
    {
        return Trajet::create($data);
    }

    public function getTrajetById(int $id): ?Trajet
    {
        return Trajet::where('idTrajet', $id)->first();
    }

    public function updateTrajet(int $id, array $data): ?Trajet
    {
        $trajet = Trajet::where('idTrajet', $id)->first();
        if ($trajet) {
            $trajet->update($data);
        }
        return $trajet;
    }

    public function deleteTrajet(int $id): bool
    {
        $trajet = Trajet::where('idTrajet', $id)->first();
        if ($trajet) {
            return $trajet->delete();
        }
        return false;
    }

    public function getTrajets()
    {
        return Trajet::with(['agent', 'compagnie', 'bus'])
            ->orderBy('dateDepart', 'desc')
            ->get();
    }
}