<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    use HasFactory;

    protected $primaryKey = 'idTarif';
    protected $fillable = [
        'idZoneDepart',
        'idZoneArrivee',
        'prix_base',
        'prix_heure_pointe',
        'prix_nuit',
        'prix_weekend',
        'devise',
        'actif',
        'date_debut',
        'date_fin'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'prix_base' => 'decimal:2',
        'prix_heure_pointe' => 'decimal:2',
        'prix_nuit' => 'decimal:2',
        'prix_weekend' => 'decimal:2',
        'date_debut' => 'date',
        'date_fin' => 'date'
    ];

    // Relations
    public function zoneDepart()
    {
        return $this->belongsTo(Zone::class, 'idZoneDepart');
    }

    public function zoneArrivee()
    {
        return $this->belongsTo(Zone::class, 'idZoneArrivee');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParZones($query, $zoneDepart, $zoneArrivee)
    {
        return $query->where('idZoneDepart', $zoneDepart)
                    ->where('idZoneArrivee', $zoneArrivee);
    }

    public function scopeValides($query, $date = null)
    {
        if ($date) {
            return $query->where(function($q) use ($date) {
                $q->whereNull('date_debut')
                  ->orWhere('date_debut', '<=', $date);
            })->where(function($q) use ($date) {
                $q->whereNull('date_fin')
                  ->orWhere('date_fin', '>=', $date);
            });
        }
        return $query;
    }

    // Méthodes utilitaires
    public function calculerPrix($date = null, $heure = null, $typeJour = null)
    {
        $prix = $this->prix_base;

        // Prix selon l'heure (heure de pointe)
        if ($heure && $this->prix_heure_pointe) {
            $heureInt = (int) $heure->format('H');
            if (($heureInt >= 7 && $heureInt <= 9) || ($heureInt >= 17 && $heureInt <= 19)) {
                $prix = $this->prix_heure_pointe;
            }
        }

        // Prix de nuit
        if ($heure && $this->prix_nuit) {
            $heureInt = (int) $heure->format('H');
            if ($heureInt >= 22 || $heureInt <= 6) {
                $prix = $this->prix_nuit;
            }
        }

        // Prix weekend
        if ($date && $this->prix_weekend) {
            $jourSemaine = $date->format('N'); // 1 (lundi) à 7 (dimanche)
            if ($jourSemaine >= 6) { // Samedi et dimanche
                $prix = $this->prix_weekend;
            }
        }

        return $prix;
    }

    public function getPrixFormateAttribute()
    {
        return number_format($this->prix_base, 0, ',', ' ') . ' ' . $this->devise;
    }
}
