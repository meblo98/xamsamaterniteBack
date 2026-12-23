<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRendezVousRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'grossesse_id' => ['required', 'integer', 'exists:grossesses,id'],
            'libelle' => ['required', 'string', 'max:255'],
            'date_rv' => ['required', 'date'],
        ];
    }

    public function messages()
    {
        return [
            'grossesse_id.required' => 'La grossesse est obligatoire.',
            'grossesse_id.exists' => 'La grossesse sélectionnée est invalide.',
            'libelle.required' => 'Le libellé est obligatoire.',
            'date_rv.required' => 'La date du rendez-vous est obligatoire.',
            'date_rv.date' => 'La date du rendez-vous doit être une date valide.',
        ];
    }
}
