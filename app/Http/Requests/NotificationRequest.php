<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NotificationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'idUtilisateur' => 'required|exists:users,id',
            'contenu' => 'required|string',
            'etat' => 'required|in:non_lue,lue',
        ];
    }
}