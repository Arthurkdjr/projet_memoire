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


class IncidentService
{
    public function createIncident(array $data): Incident
    {
        return Incident::create($data);
    }

    public function getIncidentById(int $id): ?Incident
    {
        return Incident::where('idIncident', $id)->first();
    }

    public function updateIncident(int $id, array $data): ?Incident
    {
        $incident = Incident::where('idIncident', $id)->first();
        if ($incident) {
            $incident->update($data);
        }
        return $incident;
    }

    public function deleteIncident(int $id): bool
    {
        $incident = Incident::where('idIncident', $id)->first();
        if ($incident) {
            return $incident->delete();
        }
        return false;
    }

    public function getIncidentsByTrajet(int $idTrajet)
    {
        return Incident::where('idTrajet', $idTrajet)->get();
    }
}
