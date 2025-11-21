<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trajet extends Model
{
    use HasFactory;

    protected $primaryKey = 'idTrajet';
    protected $fillable = [
        'villeDepart', 
        'villeArrivee', 
        'dateDepart', 
        'heureDepart', 
        'idAgent', 
        'idCompagnie',
        'idBus',
        'prix',
        'statut',
        'type_trajet',
        'duree_estimee',
        'distance_km'
    ];

    public function agent() {
        return $this->belongsTo(Agent::class, 'idAgent');
    }

    public function compagnie() {
        return $this->belongsTo(Compagnie::class, 'idCompagnie');
    }

    public function reservations() {
        return $this->hasMany(Reservation::class, 'idTrajet');
    }

    public function statistiques() {
        return $this->hasMany(StatistiqueVoyage::class, 'idTrajet');
    }

    public function incidents() {
        return $this->hasMany(Incident::class, 'idTrajet');
    }

    public function arrets()
    {
        return $this->hasMany(Arret::class, 'trajet_id')->orderBy('ordre');
    }

    public function bus()
    {
        return $this->belongsTo(Bus::class, 'idBus');
    }

    public function horaires()
    {
        return $this->hasMany(Horaire::class, 'idTrajet');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeParDate($query, $date)
    {
        return $query->whereDate('dateDepart', $date);
    }

    public function scopeParVilles($query, $villeDepart, $villeArrivee)
    {
        return $query->where('villeDepart', $villeDepart)
                    ->where('villeArrivee', $villeArrivee);
    }

    public function scopeUrbains($query)
    {
        return $query->where('type_trajet', 'urbain');
    }

    public function scopeInterurbains($query)
    {
        return $query->where('type_trajet', 'interurbain');
    }

    // Méthodes utilitaires
    public function getStatutFormateAttribute()
    {
        $statuts = [
            'actif' => 'Actif',
            'annule' => 'Annulé',
            'termine' => 'Terminé',
            'en_cours' => 'En cours'
        ];

        return $statuts[$this->statut] ?? ucfirst($this->statut);
    }

    public function getPrixFormateAttribute()
    {
        return number_format($this->prix, 0, ',', ' ') . ' XAF';
    }

    public function getDureeFormateeAttribute()
    {
        if (!$this->duree_estimee) return 'Non spécifiée';
        return $this->duree_estimee . ' min';
    }

    public function estAnnulable()
    {
        return in_array($this->statut, ['actif', 'en_cours']) && 
               now()->diffInHours($this->dateDepart) > 2;
    }

    public function calculerTauxRemplissage()
    {
        $placesReservees = $this->reservations()->where('statut', 'confirmee')->sum('nombrePlaces');
        $capaciteBus = $this->bus ? $this->bus->capacite : 0;
        
        if ($capaciteBus == 0) return 0;
        
        return round(($placesReservees / $capaciteBus) * 100, 2);
    }
}
