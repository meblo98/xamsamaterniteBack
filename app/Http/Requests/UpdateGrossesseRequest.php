<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGrossesseRequest extends FormRequest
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
            'date_debut' => ['required', 'date'],
            'statut' => ['required', Rule::in(['en_cours', 'termine', 'avorte'])],
            'date_prevue_accouchement' => [
                'required',
                'date',
                'after:date_debut',
            ],
        ];
    }
}
