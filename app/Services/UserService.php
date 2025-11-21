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


class UserService
{
    public function createUser(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        return User::create($data);
    }

    public function getUserById(int $id): ?User
    {
        return User::find($id);
    }

    public function updateUser(int $id, array $data): ?User
    {
        $user = User::find($id);
        if ($user) {
            $user->update($data);
        }
        return $user;
    }

    public function deleteUser(int $id): bool
    {
        return User::destroy($id);
    }

    public function getVoyageurs()
    {
        return User::where('role', 'voyageur')->get();
    }

    public function getChauffeurs()
    {
        return User::where('role', 'chauffeur')
            ->with('bus')
            ->get();
    }

    public function getAdmins()
    {
        return User::where('role', 'admin')->get();
    }

    public function getAllUsers()
    {
        return User::all();
    }
}
