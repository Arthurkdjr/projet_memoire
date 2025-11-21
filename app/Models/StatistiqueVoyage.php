<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatistiqueVoyage extends Model
{
    use HasFactory;

    protected $primaryKey = 'idStatistique';
    protected $fillable = ['idTrajet', 'nombrePassagers'];

    public function trajet() {
        return $this->belongsTo(Trajet::class, 'idTrajet');
    }
}
