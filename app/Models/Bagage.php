<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bagage extends Model
{
    use HasFactory;

    protected $primaryKey = 'idBagage';
    protected $fillable = [
        'idReservation',
        'description',
        'poids',
        'dimensions',
        'type_bagage',
        'tarif_supplement',
        'statut',
        'notes'
    ];

    protected $casts = [
        'poids' => 'decimal:2',
        'tarif_supplement' => 'decimal:2'
    ];

    // Relations
    public function reservation()
    {
        return $this->belongsTo(Reservation::class, 'idReservation');
    }

    public function utilisateur()
    {
        return $this->hasOneThrough(User::class, Reservation::class, 'idReservation', 'id', 'idReservation', 'idVoyageur');
    }

    // Scopes
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeEnregistres($query)
    {
        return $query->where('statut', 'enregistre');
    }

    public function scopeCharges($query)
    {
        return $query->where('statut', 'charge');
    }

    public function scopeLivre($query)
    {
        return $query->where('statut', 'livre');
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type_bagage', $type);
    }

    // Méthodes utilitaires
    public function getPoidsFormateAttribute()
    {
        return $this->poids ? $this->poids . ' kg' : 'Non spécifié';
    }

    public function getTarifFormateAttribute()
    {
        return number_format($this->tarif_supplement, 0, ',', ' ') . ' XAF';
    }

    public function estGratuit()
    {
        return $this->tarif_supplement == 0;
    }

    public function peutEtreCharge()
    {
        return in_array($this->statut, ['enregistre', 'decharge']);
    }

    public function peutEtreLivre()
    {
        return $this->statut === 'charge';
    }

    // Événements
    protected static function boot()
    {
        parent::boot();

        static::updating(function ($bagage) {
            if ($bagage->isDirty('statut')) {
                // Log du changement de statut
                \Log::info("Bagage {$bagage->idBagage} : statut changé de {$bagage->getOriginal('statut')} à {$bagage->statut}");
            }
        });
    }
}
