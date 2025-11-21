<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Pas de idUtilisateur dans la migration, on le retire
            'idTrajet' => 'required|exists:trajets,idTrajet',  // correspond à la clé étrangère dans la migration
            'description' => 'required|string',
            'dateIncident' => 'required|date',               // ajouté car présent en migration
            'statut' => 'required|string',                    // ajouté car présent en migration
        ];
    }
}
