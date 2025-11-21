<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idReservation' => 'required|exists:reservations,idReservation', // colonne correcte dans la migration
            'montant' => 'required|numeric|min:0',
            'modePaiement' => 'required|string', // corrigé de methodePaiement à modePaiement (selon migration)
            'datePaiement' => 'required|date',   // ajouté car présent en migration
            // 'statut' n'existe pas dans ta migration donc à retirer ou à ajouter en migration
        ];
    }
}
