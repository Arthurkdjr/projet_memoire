<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bus extends Model
{
    use HasFactory;

    protected $table = 'bus';
    protected $primaryKey = 'idBus';
    protected $fillable = [
        'immatriculation', 
        'capacite', 
        'idChauffeur',
        'idCompagnie',
        'statut',
        'type_bus',
        'marque',
        'modele',
        'annee_fabrication',
        'couleur'
    ];

    protected $casts = [
        'annee_fabrication' => 'integer',
        'capacite' => 'integer'
    ];

    // Relations
    public function chauffeur()
    {
        return $this->belongsTo(User::class, 'idChauffeur');
    }

    public function compagnie()
    {
        return $this->belongsTo(Compagnie::class, 'idCompagnie');
    }

    public function trajets()
    {
        return $this->hasMany(Trajet::class, 'idBus');
    }

    public function positions()
    {
        return $this->hasMany(PositionBus::class, 'bus_id');
    }

    // Scopes
    public function scopeDisponibles($query)
    {
        return $query->where('statut', 'disponible');
    }

    public function scopeEnService($query)
    {
        return $query->where('statut', 'en_service');
    }

    public function scopeUrbains($query)
    {
        return $query->where('type_bus', 'urbain');
    }

    public function scopeInterurbains($query)
    {
        return $query->where('type_bus', 'interurbain');
    }
}

