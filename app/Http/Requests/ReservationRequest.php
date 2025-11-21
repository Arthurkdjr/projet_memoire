<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // idVoyageur retiré : on utilise l'utilisateur authentifié pour la sécurité
            'idTrajet' => 'required|exists:trajets,idTrajet',
            'nombrePlaces' => 'required|integer|min:1|max:50', // Limite raisonnable
            'dateReservation' => 'nullable|date|after_or_equal:today', // Optionnel, mais doit être aujourd'hui ou dans le futur
        ];
    }
    
    public function messages(): array
    {
        return [
            'idTrajet.required' => 'Le trajet est requis.',
            'idTrajet.exists' => 'Le trajet sélectionné n\'existe pas.',
            'nombrePlaces.required' => 'Le nombre de places est requis.',
            'nombrePlaces.min' => 'Le nombre de places doit être d\'au moins 1.',
            'nombrePlaces.max' => 'Le nombre de places ne peut pas dépasser 50.',
            'dateReservation.date' => 'La date de réservation doit être une date valide.',
            'dateReservation.after_or_equal' => 'La date de réservation doit être aujourd\'hui ou dans le futur.',
        ];
    }
}
