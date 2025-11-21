<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    use HasFactory;

    protected $primaryKey = 'idIncident';
    protected $fillable = [
        'idTrajet', 
        'description', 
        'dateIncident', 
        'statut',
        'type',
        'idBus',
        'idAgent'
    ];

    public function trajet() {
        return $this->belongsTo(Trajet::class, 'idTrajet');
    }

    public function agent() {
        return $this->belongsTo(Agent::class, 'idAgent');
    }

    public function bus() {
        return $this->belongsTo(Bus::class, 'idBus');
    }
}
