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


class NotificationService
{
    public function createNotification(array $data): Notification
    {
        return Notification::create($data);
    }

    public function getNotificationById(int $id): ?Notification
    {
        return Notification::where('idNotification', $id)->first();
    }

    public function updateNotification(int $id, array $data): ?Notification
    {
        $notification = Notification::where('idNotification', $id)->first();
        if ($notification) {
            $notification->update($data);
        }
        return $notification;
    }

    public function deleteNotification(int $id): bool
    {
        $notification = Notification::where('idNotification', $id)->first();
        if ($notification) {
            return $notification->delete();
        }
        return false;
    }

    public function getNotificationsByUser(int $idUtilisateur)
    {
        return Notification::where('idUtilisateur', $idUtilisateur)->latest()->get();
    }
}