<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Grossesse;
use Illuminate\Http\Response;
use App\Services\GrossesseService;
use Illuminate\Support\Facades\Auth;
use App\Services\PatientAccessService;
use App\Http\Requests\StoreGrossesseRequest;
use App\Http\Requests\UpdateGrossesseRequest;

class GrossesseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = Auth::user();
        $this->authorize('viewAny', Grossesse::class);

        $grossesses = app(PatientAccessService::class)
            ->accessiblePregnancies($user)
            ->with('patiente.user')
            ->get();

        return response()->json([
            'Liste_des_grossesses' => $grossesses,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGrossesseRequest $request)
    {
        $user = Auth::user();
        $this->authorize('create', Grossesse::class);

        $patienteId = $request->input('patiente_id');
        $patiente = app(PatientAccessService::class)
            ->accessiblePatients($user)
            ->find($patienteId);
        if (!$patiente) {
            return response()->json([
                'message' => 'La patiente n\'existe pas.',
            ], 404);
        }

        $dateNaissance = $patiente->date_de_naissance;
        $agePatiente = Carbon::parse($dateNaissance)->age;
        // Vérifier si la patiente a au moins 12 ans
        if ($agePatiente < 12) {
            return response()->json([
                'message' => 'La patiente doit avoir au moins 12 ans pour ajouter une grossesse.',
            ], 422);
        }

        // Vérifier si la patiente a déjà une grossesse en cours
        $lastGrossesse = $patiente->grossesses()->latest()->first();
        if ($lastGrossesse && $lastGrossesse->statut != 'termine' && $lastGrossesse->statut != 'avorte') {
            return response()->json([
                'message' => 'La patiente a déjà une grossesse en cours.',
            ], 422);
        }

        // Vérifier si la patiente a déjà accouché il y a moins de 28 jours
        if ($lastGrossesse && $lastGrossesse->statut == 'termine' && $lastGrossesse->accouchement->date_accouchement->diffInDays(Carbon::now()) < 28) {
            return response()->json([
                'message' => 'La patiente a déjà accouché il y a moins de 28 jours.',
            ], 422);
        }
        // Définir la date prévue pour l'accouchement en ajoutant 280 jours à la date de début
        $dateDebut = $request->input('date_debut');
        $datePrevueAccouchement = Carbon::parse($dateDebut)->addDays(280);

        // Mettre à jour la requête avec la date prévue pour l'accouchement
        $request->merge(['date_prevue_accouchement' => $datePrevueAccouchement]);
        // Créer la grossesse
        $grossesse = Grossesse::create([
            'patiente_id' => $patiente->getKey(),
            'date_debut' => $dateDebut,
            'date_prevue_accouchement' => $datePrevueAccouchement,
        ]);

        // Planifier les rendez-vous via le service
        GrossesseService::planifierRendezVous($grossesse);

        return response()->json([
            'message' => 'Grossesse et rendez-vous ajoutés avec succès.',
            'grossesse' => $grossesse,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = Auth::user();
        $query = app(PatientAccessService::class)
            ->accessiblePregnancies($user)
            ->with('accouchement', 'rendezVous');

        if ($user->hasAnyRole(['admin', 'sage-femme'])) {
            $query->with('rendezVous.consultation', 'conseils');
        }

        $grossesse = $query->findOrFail($id);
        $this->authorize('view', $grossesse);

        return response()->json($grossesse);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Grossesse $grossesse)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGrossesseRequest $request, $id)
    {
        $grossesse = app(PatientAccessService::class)
            ->accessiblePregnancies(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $grossesse);

        $grossesse->update($request->validated());

        return response()->json([
            'message' => 'Grossesse mise à jour avec succès',
            'data' => $grossesse->fresh(),
        ], Response::HTTP_OK);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $accessiblePregnancy = app(PatientAccessService::class)
            ->accessiblePregnancies(Auth::user())
            ->findOrFail($id);

        $this->authorize('delete', $accessiblePregnancy);
    }
}
