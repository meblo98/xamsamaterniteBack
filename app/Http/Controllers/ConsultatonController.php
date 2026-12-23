<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsultatonRequest;
use App\Http\Requests\UpdateConsultatonRequest;
use App\Models\Consultaton;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ConsultatonController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Consultaton::class);

        $consultations = app(PatientAccessService::class)
            ->accessibleConsultations(Auth::user())
            ->with('rendezVous.grossesse.patiente')
            ->get();

        return response()->json($consultations, Response::HTTP_OK);
    }

    public function create()
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function store(StoreConsultatonRequest $request)
    {
        $validated = $request->validated();
        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->findOrFail($validated['rendez_vous_id']);
        $this->authorize('create', [Consultaton::class, $rendezVous]);

        $consultation = Consultaton::query()->create([
            ...$validated,
            'sage_femme_id' => Auth::user()->sageFemme->getKey(),
        ]);

        return response()->json([
            'message' => 'Consultation créée avec succès.',
            'data' => $consultation,
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $consultation = app(PatientAccessService::class)
            ->accessibleConsultations(Auth::user())
            ->with('rendezVous.grossesse.patiente')
            ->findOrFail($id);
        $this->authorize('view', $consultation);

        return response()->json($consultation, Response::HTTP_OK);
    }

    public function getConsultationsByPatient($patientId)
    {
        $this->authorize('viewAny', Consultaton::class);

        $consultations = app(PatientAccessService::class)
            ->accessibleConsultations(Auth::user())
            ->whereHas('rendezVous.grossesse', fn ($query) => $query->where(
                'patiente_id',
                $patientId,
            ))
            ->with('rendezVous.grossesse.patiente')
            ->get();

        return response()->json(['consultations' => $consultations], Response::HTTP_OK);
    }

    public function edit(Consultaton $consultaton)
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function update(UpdateConsultatonRequest $request, $id)
    {
        $consultation = app(PatientAccessService::class)
            ->accessibleConsultations(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $consultation);

        $consultation->update($request->validated());

        return response()->json([
            'message' => 'Consultation mise à jour avec succès.',
            'data' => $consultation->fresh(),
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $consultation = app(PatientAccessService::class)
            ->accessibleConsultations(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $consultation);

        return response()->json([
            'message' => 'La suppression d’une consultation n’est pas autorisée.',
        ], Response::HTTP_FORBIDDEN);
    }
}
