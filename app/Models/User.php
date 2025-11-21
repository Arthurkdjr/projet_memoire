<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'role',
        'telephone',
        'adresse',
        'date_naissance',
        'genre',
        'photo_profil',
        'fcm_token'
    ];

    // Relations
    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'idVoyageur');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'idUtilisateur');
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class, 'idUtilisateur');
    }

    // Définition des rôles
    public function isVoyageur()
    {
        return $this->role === 'voyageur';
    }

    public function isChauffeur()
    {
        return $this->role === 'chauffeur';
    }

    public function isAdministrateur()
    {
        return $this->role === 'admin';
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_naissance' => 'date',
        ];
    }

    // Relations supplémentaires
    public function bus()
    {
        return $this->hasOne(Bus::class, 'idChauffeur');
    }

    public function fidelite()
    {
        return $this->hasOne(Fidelite::class, 'idUtilisateur');
    }

    public function bagages()
    {
        return $this->hasManyThrough(Bagage::class, Reservation::class, 'idVoyageur', 'idReservation');
    }

    // Méthodes utilitaires
    public function getNomCompletAttribute()
    {
        return $this->prenom . ' ' . $this->nom;
    }

    public function isActif()
    {
        return $this->email_verified_at !== null;
    }
}
