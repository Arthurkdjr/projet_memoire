<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    use HasFactory;

    protected $primaryKey = 'idPaiement';
    protected $fillable = [
        'idReservation',
        'idAgent',
        'montant',
        'devise',
        'modePaiement',
        'statut',
        'reference',
        'operateur_mobile',
        'numero_telephone',
        'description',
        'est_rembourse',
        'date_remboursement',
        'motif_remboursement',
        'donnees_api',
        'datePaiement'
    ];

    protected $casts = [
        'datePaiement' => 'datetime',
        'date_remboursement' => 'datetime',
        'est_rembourse' => 'boolean',
        'donnees_api' => 'array',
        'montant' => 'decimal:2'
    ];

    public function reservation() {
        return $this->belongsTo(Reservation::class, 'idReservation');
    }

    public function agent() {
        return $this->belongsTo(Agent::class, 'idAgent');
    }

    // Scope pour filtrer par statut
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeConfirme($query)
    {
        return $query->where('statut', 'confirme');
    }

    public function scopeEchoue($query)
    {
        return $query->where('statut', 'echoue');
    }

    public function scopeRembourse($query)
    {
        return $query->where('est_rembourse', true);
    }

    // Méthodes utilitaires
    public function estEnAttente()
    {
        return $this->statut === 'en_attente';
    }

    public function estConfirme()
    {
        return $this->statut === 'confirme';
    }

    public function estEchoue()
    {
        return $this->statut === 'echoue';
    }

    public function peutEtreRembourse()
    {
        return $this->estConfirme() && !$this->est_rembourse;
    }
}
