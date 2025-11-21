<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $primaryKey = 'idReservation';
    protected $fillable = [
        'idVoyageur',
        'idTrajet',
        'idAgent',
        'dateReservation',
        'nombrePlaces',
        'statut',
        'code',
    ];

    public function utilisateur() {
        return $this->belongsTo(User::class, 'idVoyageur');
    }

    public function voyageur() {
        return $this->belongsTo(User::class, 'idVoyageur');
    }

    public function trajet() {
        return $this->belongsTo(Trajet::class, 'idTrajet');
    }

    public function agent() {
        return $this->belongsTo(Agent::class, 'idAgent');
    }

    public function paiement() {
        return $this->hasOne(Paiement::class, 'idReservation');
    }

    public function bagages()
    {
        return $this->hasMany(Bagage::class, 'idReservation');
    }

    // Scopes
    public function scopeParStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeConfirmees($query)
    {
        return $query->where('statut', 'confirmee');
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeAnnulees($query)
    {
        return $query->where('statut', 'annulee');
    }

    public function scopePayees($query)
    {
        return $query->where('statut', 'payee');
    }

    public function scopeParDate($query, $date)
    {
        return $query->whereDate('dateReservation', $date);
    }

    public function scopeParTrajet($query, $idTrajet)
    {
        return $query->where('idTrajet', $idTrajet);
    }

    // Méthodes utilitaires
    public function getStatutFormateAttribute()
    {
        $statuts = [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'payee' => 'Payée',
            'annulee' => 'Annulée',
            'terminee' => 'Terminée'
        ];

        return $statuts[$this->statut] ?? ucfirst($this->statut);
    }

    public function getCodeFormateAttribute()
    {
        return strtoupper($this->code);
    }

    public function getMontantTotalAttribute()
    {
        $montantTrajet = $this->trajet ? $this->trajet->prix * $this->nombrePlaces : 0;
        $montantBagages = $this->bagages()->sum('tarif_supplement');
        
        return $montantTrajet + $montantBagages;
    }

    public function getMontantTotalFormateAttribute()
    {
        return number_format($this->montant_total, 0, ',', ' ') . ' XAF';
    }

    public function estAnnulable()
    {
        return in_array($this->statut, ['en_attente', 'confirmee']) && 
               now()->diffInHours($this->trajet->dateDepart) > 2;
    }

    public function estPayee()
    {
        // Vérifier si la réservation a le statut 'payee' OU si elle a un paiement confirmé
        return $this->statut === 'payee' || ($this->paiement && $this->paiement->statut === 'confirme');
    }

    public function annuler()
    {
        if ($this->estAnnulable()) {
            $this->statut = 'annulee';
            $this->save();
            
            // Remboursement si payée
            if ($this->estPayee()) {
                // Logique de remboursement
                \Log::info("Réservation {$this->idReservation} annulée - remboursement nécessaire");
            }
            
            return true;
        }
        return false;
    }
}
