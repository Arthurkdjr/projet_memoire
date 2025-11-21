<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compagnie extends Model
{
    use HasFactory;

    protected $primaryKey = 'idCompagnie';
    protected $fillable = [
        'nom', 
        'description', 
        'email', 
        'telephone', 
        'adresse', 
        'ville', 
        'pays', 
        'site_web'
    ];

    public function trajets() {
        return $this->hasMany(Trajet::class, 'idCompagnie');
    }
}
