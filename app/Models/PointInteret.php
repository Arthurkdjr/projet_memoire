<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PointInteret extends Model
{
    use HasFactory;

    protected $primaryKey = 'idPointInteret';
    protected $fillable = [
        'nom',
        'type',
        'description',
        'adresse',
        'latitude',
        'longitude',
        'telephone',
        'horaires',
        'actif'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8'
    ];

    // Relations
    public function zone()
    {
        return $this->belongsTo(Zone::class, 'idZone');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeHopitaux($query)
    {
        return $query->where('type', 'hopital');
    }

    public function scopeEcoles($query)
    {
        return $query->where('type', 'ecole');
    }

    public function scopeMarches($query)
    {
        return $query->where('type', 'marche');
    }

    public function scopeBanques($query)
    {
        return $query->where('type', 'banque');
    }

    public function scopeRestaurants($query)
    {
        return $query->where('type', 'restaurant');
    }

    public function scopeProcheDe($query, $latitude, $longitude, $distanceKm = 5)
    {
        return $query->whereRaw("
            (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * 
            cos(radians(longitude) - radians(?)) + sin(radians(?)) * 
            sin(radians(latitude)))) <= ?
        ", [$latitude, $longitude, $latitude, $distanceKm]);
    }

    // Méthodes utilitaires
    public function getCoordonneesAttribute()
    {
        return [
            'lat' => $this->latitude,
            'lng' => $this->longitude
        ];
    }

    public function distanceVers($latitude, $longitude)
    {
        if (!$this->latitude || !$this->longitude) {
            return null;
        }

        $lat1 = deg2rad($this->latitude);
        $lon1 = deg2rad($this->longitude);
        $lat2 = deg2rad($latitude);
        $lon2 = deg2rad($longitude);

        $dlat = $lat2 - $lat1;
        $dlon = $lon2 - $lon1;

        $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return round(6371 * $c, 2); // Distance en km
    }

    public function getDistanceFormateeAttribute()
    {
        return $this->distance . ' km';
    }

    public function getHorairesArrayAttribute()
    {
        if (!$this->horaires) return [];
        return explode(',', $this->horaires);
    }

    public function estOuvert($heure = null)
    {
        if (!$this->horaires || !$heure) return true;
        
        $horaires = $this->getHorairesArrayAttribute();
        $heureActuelle = $heure->format('H:i');
        
        foreach ($horaires as $horaire) {
            if (str_contains($horaire, $heureActuelle)) {
                return true;
            }
        }
        
        return false;
    }

    public function getTypeFormateAttribute()
    {
        $types = [
            'hopital' => 'Hôpital',
            'ecole' => 'École',
            'marche' => 'Marché',
            'banque' => 'Banque',
            'restaurant' => 'Restaurant',
            'general' => 'Général'
        ];

        return $types[$this->type] ?? ucfirst($this->type);
    }
}
