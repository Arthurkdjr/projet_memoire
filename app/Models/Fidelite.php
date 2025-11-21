<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fidelite extends Model
{
    use HasFactory;

    protected $table = 'fidelite';
    protected $primaryKey = 'idFidelite';
    protected $fillable = [
        'idUtilisateur',
        'points_actuels',
        'points_totaux',
        'niveau',
        'voyages_effectues',
        'montant_total_depense',
        'date_dernier_voyage',
        'actif'
    ];

    protected $casts = [
        'actif' => 'boolean',
        'points_actuels' => 'integer',
        'points_totaux' => 'integer',
        'voyages_effectues' => 'integer',
        'montant_total_depense' => 'decimal:2',
        'date_dernier_voyage' => 'date'
    ];

    // Relations
    public function utilisateur()
    {
        return $this->belongsTo(User::class, 'idUtilisateur');
    }

    // Scopes
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeParNiveau($query, $niveau)
    {
        return $query->where('niveau', $niveau);
    }

    public function scopeBronze($query)
    {
        return $query->where('niveau', 'bronze');
    }

    public function scopeArgent($query)
    {
        return $query->where('niveau', 'argent');
    }

    public function scopeOr($query)
    {
        return $query->where('niveau', 'or');
    }

    public function scopePlatine($query)
    {
        return $query->where('niveau', 'platine');
    }

    // Méthodes utilitaires
    public function ajouterPoints($points)
    {
        $this->points_actuels += $points;
        $this->points_totaux += $points;
        $this->verifierNiveau();
        $this->save();
    }

    public function depenserPoints($points)
    {
        if ($this->points_actuels >= $points) {
            $this->points_actuels -= $points;
            $this->save();
            return true;
        }
        return false;
    }

    public function verifierNiveau()
    {
        $ancienNiveau = $this->niveau;
        
        if ($this->points_totaux >= 1000) {
            $this->niveau = 'platine';
        } elseif ($this->points_totaux >= 500) {
            $this->niveau = 'or';
        } elseif ($this->points_totaux >= 200) {
            $this->niveau = 'argent';
        } else {
            $this->niveau = 'bronze';
        }

        if ($ancienNiveau !== $this->niveau) {
            // Notification de changement de niveau
            $this->utilisateur->notifications()->create([
                'message' => "Félicitations ! Vous êtes maintenant niveau {$this->niveau}",
                'type' => 'fidelite',
                'statut' => 'non_vue'
            ]);
        }
    }

    public function getPointsFormatesAttribute()
    {
        return number_format($this->points_actuels, 0, ',', ' ') . ' points';
    }

    public function getMontantFormateAttribute()
    {
        return number_format($this->montant_total_depense, 0, ',', ' ') . ' XAF';
    }

    public function getAvantagesAttribute()
    {
        $avantages = [
            'bronze' => ['reduction' => 0, 'description' => 'Niveau de base'],
            'argent' => ['reduction' => 5, 'description' => '5% de réduction'],
            'or' => ['reduction' => 10, 'description' => '10% de réduction'],
            'platine' => ['reduction' => 15, 'description' => '15% de réduction']
        ];

        return $avantages[$this->niveau] ?? $avantages['bronze'];
    }

    public function calculerReduction($montant)
    {
        $avantages = $this->avantages;
        return ($montant * $avantages['reduction']) / 100;
    }
}
