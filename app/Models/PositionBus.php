<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PositionBus extends Model
{
    use HasFactory;

    protected $fillable = [
        'bus_id',
        'latitude',
        'longitude',
        'vitesse',
        'direction',
    ];

    public function bus()
    {
        return $this->belongsTo(Bus::class, 'bus_id', 'idBus');
    }
}
