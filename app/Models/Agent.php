<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    protected $primaryKey = 'idAgent';
    protected $fillable = ['nom', 'prenom', 'email', 'motDePasse', 'idCompagnie'];

    public function trajets() {
        return $this->hasMany(Trajet::class, 'idAgent');
    }

    public function compagnie() {
        return $this->belongsTo(Compagnie::class, 'idCompagnie');
    }

    public function incidents() {
        return $this->hasMany(Incident::class, 'idAgent');
    }

    public function paiements() {
        return $this->hasMany(Paiement::class, 'idAgent');
    }

    public function reservations() {
        return $this->hasMany(Reservation::class, 'idAgent');
    }
}
