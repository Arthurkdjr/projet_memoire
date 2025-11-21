<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Arret extends Model
{
    protected $fillable = [
        'trajet_id',
        'nom',
        'ordre',
        'horaire',
    ];

    public function trajet()
    {
        return $this->belongsTo(Trajet::class, 'trajet_id', 'idTrajet');
    }
}
