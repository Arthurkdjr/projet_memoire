<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // L'utilisateur peut modifier son propre profil, ou doit être admin pour modifier d'autres utilisateurs
        $user = $this->user();
        $userId = $this->route('id') ?? $this->route('utilisateur');
        
        // Pour la création (POST), autoriser si authentifié
        if ($this->isMethod('post')) {
            return $user !== null;
        }
        
        // Pour la modification (PUT/PATCH), autoriser si c'est son propre profil ou s'il est admin
        if ($userId && $user) {
            return $user->id == $userId || $user->isAdministrateur();
        }
        
        return $user !== null;
    }

    public function rules(): array
    {
        $userId = $this->route('user');

        return [
            'nom_complet' => 'sometimes|string|max:255',
            'nom' => 'sometimes|string|max:255',
            'prenom' => 'sometimes|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => $this->isMethod('post') ? 'required|string|min:6' : 'nullable|string|min:6',
            'telephone' => 'sometimes|string|max:20',
            // 'type_utilisateur' retiré : utiliser uniquement 'role' pour la cohérence
            'role' => 'sometimes|in:admin,voyageur,chauffeur,agent',
        ];
    }
}
