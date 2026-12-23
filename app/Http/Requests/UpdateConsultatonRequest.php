<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConsultatonRequest extends FormRequest
{
    public function authorize()
    {
        return true; // Autorise cette validation pour tous les utilisateurs
    }

    public function rules()
    {
        return [
            'date' => 'sometimes|required|date',
            'terme' => 'sometimes|required|string|max:255',
            'SA' => 'sometimes|required|integer',
            'plaintes' => 'nullable|string',
            'mois' => 'sometimes|required|integer',
            'poids' => 'sometimes|required|numeric',
            'taille' => 'sometimes|required|numeric',
            'PB' => 'nullable|numeric',
            'temperature' => 'sometimes|required|numeric',
            'urine' => 'nullable|string',
            'sucre' => 'nullable|string',
            'TA' => 'sometimes|required|numeric',
            'pouls' => 'sometimes|required|integer',
            'EG' => 'nullable|string',
            'muqueuse' => 'nullable|string',
            'mollet' => 'nullable|string',
            'OMI' => 'nullable|string',
            'examen_seins' => 'nullable|string',
            'hu' => 'nullable|string',
            'speculum' => 'nullable|string',
            'tv' => 'nullable|string',
            'fer_ac_folique' => 'nullable|string',
            'milda' => 'nullable|string',
            'autre_traitement' => 'nullable|string',
            'maf' => 'nullable|string',
            'bdcf' => 'nullable|string',
            'alb' => 'nullable|string',
            'vat' => 'nullable|string',
            'tpi' => 'nullable|string',
            'palpation' => 'nullable|string',
            'bdc' => 'nullable|string',
            'presentation' => 'nullable|string',
            'bassin' => 'nullable|string',
            'pelvimetre_externe' => 'nullable|string',
            'pelvimetre_interne' => 'nullable|string',
            'biischiatique' => 'nullable|numeric',
            'trillat' => 'nullable|numeric',
            'lign_innominees' => 'nullable|string',
            'autre_examen' => 'nullable|string',
            'resultat' => 'nullable|string',
            'lieu_accouchement_apre_consentement' => 'nullable|string',
            'traitement' => 'nullable|string',
        ];
    }
}
