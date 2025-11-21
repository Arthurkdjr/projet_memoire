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


class PaiementService
{
    public function createPaiement(array $data): Paiement
    {
        return Paiement::create($data);
    }

    public function getPaiementById(int $id): ?Paiement
    {
        return Paiement::where('idPaiement', $id)->first();
    }

    public function updatePaiement(int $id, array $data): ?Paiement
    {
        $paiement = Paiement::where('idPaiement', $id)->first();
        if ($paiement) {
            $paiement->update($data);
        }
        return $paiement;
    }

    public function deletePaiement(int $id): bool
    {
        $paiement = Paiement::where('idPaiement', $id)->first();
        if ($paiement) {
            return $paiement->delete();
        }
        return false;
    }

    public function getPaiements()
    {
        return Paiement::with(['reservation'])->get();
    }
}
