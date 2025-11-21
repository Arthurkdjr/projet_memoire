<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Horaire extends Model
{
    use HasFactory;

    protected $primaryKey = 'idHoraire';
    protected $fillable = [
        'idTrajet',
        'heure_depart',
        'heure_arrivee_prevue',
        'jours_semaine',
        'actif',
        'type_horaire',
        'date_debut',
        'date_fin'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'heure_depart' => 'datetime',
        'heure_arrivee_prevue' => 'datetime',
        'date_debut' => 'date',
        'date_fin' => 'date'
    ];

    // Relations
    public function trajet()
    {
        return $this->belongsTo(Trajet::class, 'idTrajet');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeReguliers($query)
    {
        return $query->where('type_horaire', 'regulier');
    }

    public function scopeParJour($query, $jour)
    {
        return $query->where('jours_semaine', 'like', '%' . $jour . '%');
    }

    // Méthodes utilitaires
    public function getJoursSemaineArrayAttribute()
    {
        return explode(',', $this->jours_semaine);
    }

    public function estActifPourDate($date)
    {
        if (!$this->actif) return false;
        
        if ($this->date_debut && $date < $this->date_debut) return false;
        if ($this->date_fin && $date > $this->date_fin) return false;
        
        $jourSemaine = strtolower($date->format('l'));
        return str_contains($this->jours_semaine, $jourSemaine);
    }
}
