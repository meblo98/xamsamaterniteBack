<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAccouchementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lieu' => ['sometimes', 'required', 'in:maternité,domicile'],
            'mode' => ['sometimes', 'required', 'in:naturel,instrumental,césarienne'],
            'date' => ['sometimes', 'required', 'date'],
            'heure' => ['sometimes', 'required', 'date_format:H:i'],
            'terme' => ['sometimes', 'required', 'string', 'max:255'],
            'mois_grossesse' => ['sometimes', 'required', 'integer', 'min:1', 'max:9'],
            'debut_travail' => ['sometimes', 'required', 'date_format:H:i'],
            'perinee' => ['sometimes', 'required', 'in:intact,episiotomie,dechirure'],
            'pathologie' => ['sometimes', 'nullable', 'string', 'max:255'],
            'evolution_reanimation' => ['sometimes', 'required', 'in:favorable,transfert,décès'],
        ];
    }
}
