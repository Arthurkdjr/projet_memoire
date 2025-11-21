<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest; 

class TrajetRequest extends FormRequest
{
    public function authorize(): bool { return true; }

   public function rules(): array
{
    // Si l'utilisateur est agent, idAgent et idCompagnie seront automatiquement assignés
    $user = $this->user();
    $isAgent = $user && $user->role === 'agent';
    
    return [
        'villeDepart' => 'required|string|max:255',
        'villeArrivee' => 'required|string|max:255',
        'heureDepart' => 'required|date_format:H:i',
        'dateDepart' => 'required|date|after_or_equal:today',
        'prix' => 'required|numeric|min:0.01', // Prix doit être positif (minimum 0.01)
        'type_trajet' => 'nullable|in:urbain,interurbain',
        'duree_estimee' => 'nullable|integer|min:1',
        'distance_km' => 'nullable|numeric|min:0',
        // idChauffeur retiré : utiliser idBus directement, ou créer/assigner un bus avec chauffeur
        'idBus' => 'nullable|exists:bus,idBus',
        'idAgent' => $isAgent ? 'nullable|exists:agents,idAgent' : 'required|exists:agents,idAgent',
        'idCompagnie' => $isAgent ? 'nullable|exists:compagnies,idCompagnie' : 'required|exists:compagnies,idCompagnie',
    ];
}

}
