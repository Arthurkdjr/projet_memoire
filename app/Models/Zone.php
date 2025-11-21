<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Zone extends Model
{
    use HasFactory;

    protected $primaryKey = 'idZone';
    protected $fillable = [
        'nom',
        'description',
        'type_zone',
        'latitude',
        'longitude',
        'actif'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8'
    ];

    // Relations
    public function tarifsDepart()
    {
        return $this->hasMany(Tarif::class, 'idZoneDepart');
    }

    public function tarifsArrivee()
    {
        return $this->hasMany(Tarif::class, 'idZoneArrivee');
    }

    public function pointsInteret()
    {
        return $this->hasMany(PointInteret::class, 'idZone');
    }

    // Scopes
    public function scopeActives($query)
    {
        return $query->where('actif', true);
    }

    public function scopeQuartiers($query)
    {
        return $query->where('type_zone', 'quartier');
    }

    public function scopeCentreVille($query)
    {
        return $query->where('type_zone', 'centre_ville');
    }

    public function scopePeripherie($query)
    {
        return $query->where('type_zone', 'peripherie');
    }

    // Méthodes utilitaires
    public function getCoordonneesAttribute()
    {
        return [
            'lat' => $this->latitude,
            'lng' => $this->longitude
        ];
    }

    public function distanceVers($zone)
    {
        if (!$this->latitude || !$this->longitude || !$zone->latitude || !$zone->longitude) {
            return null;
        }

        $lat1 = deg2rad($this->latitude);
        $lon1 = deg2rad($this->longitude);
        $lat2 = deg2rad($zone->latitude);
        $lon2 = deg2rad($zone->longitude);

        $dlat = $lat2 - $lat1;
        $dlon = $lon2 - $lon1;

        $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return 6371 * $c; // Distance en km
    }
}
