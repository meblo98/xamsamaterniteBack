<?php

namespace App\Http\Requests;

use App\Models\Patiente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatienteRequest extends FormRequest
{
    public function authorize()
    {
        return true; // Mettre à jour selon vos besoins de sécurité
    }

    public function rules()
    {
        $patienteId = $this->route('patiente');
        $userId = $patienteId
            ? Patiente::query()->whereKey($patienteId)->value('user_id')
            : null;

        return [
            'prenom' => ['sometimes', 'required', 'string', 'max:255'],
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'adresse' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'telephone' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
                Rule::unique('users', 'telephone')->ignore($userId),
            ],
            'lieu_de_naissance' => ['sometimes', 'required', 'string', 'max:255'],
            'date_de_naissance' => ['sometimes', 'required', 'date'],
            'profession' => ['sometimes', 'required', 'string', 'max:255'],
            'badien_gox_id' => ['sometimes', 'nullable', 'exists:badien_goxes,id'],
        ];
    }
}
