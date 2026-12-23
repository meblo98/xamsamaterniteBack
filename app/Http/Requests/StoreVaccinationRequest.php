<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVaccinationRequest extends FormRequest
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
            'nom' => ['required', 'string', 'max:255'],
            'observation' => ['nullable', 'string', 'max:255'],
            'dose' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'date_vaccination' => ['nullable', 'date'],
            'enfant_id' => ['required', 'integer', 'exists:enfants,id'],
        ];
    }
}
