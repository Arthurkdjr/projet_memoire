<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $busId = $this->route('id');
        
        return [
            'immatriculation' => 'required|string|max:255|unique:bus,immatriculation,' . ($busId ? 'idBus,' . $busId : 'NULL,idBus'),
            'capacite' => 'required|integer|min:1',
            'idCompagnie' => 'nullable|exists:compagnies,idCompagnie',
            'idChauffeur' => 'nullable|exists:users,id',
            'statut' => 'nullable|in:disponible,en_service,maintenance',
            'type_bus' => 'nullable|in:urbain,interurbain,minibus',
            'marque' => 'nullable|string|max:255',
            'modele' => 'nullable|string|max:255',
            'annee_fabrication' => 'nullable|integer|min:2000|max:' . date('Y'),
            'couleur' => 'nullable|string|max:50',
        ];
    }
}
