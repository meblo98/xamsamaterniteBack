<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVaccinationRequest;
use App\Http\Requests\UpdateVaccinationRequest;
use App\Models\Enfant;
use App\Models\Vaccination;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VaccinationController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Vaccination::class);

        $vaccinations = app(PatientAccessService::class)
            ->accessibleVaccinations(Auth::user())
            ->with('enfant')
            ->get();

        return response()->json([
            'Liste des vaccinations' => $vaccinations,
        ], Response::HTTP_OK);
    }

    public function create()
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function store(StoreVaccinationRequest $request)
    {
        $validated = $request->validated();
        $enfant = app(PatientAccessService::class)
            ->accessibleChildren(Auth::user())
            ->findOrFail($validated['enfant_id']);
        $this->authorize('create', [Vaccination::class, $enfant]);

        $vaccination = Vaccination::query()->create([
            'enfant_id' => $enfant->getKey(),
            'nom' => $validated['nom'],
            'dose' => $validated['dose'],
            'observation' => $validated['observation'] ?? null,
            'date' => $validated['date'],
            'date_vaccination' => $validated['date_vaccination'] ?? null,
        ]);

        return response()->json($vaccination, Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $vaccination = app(PatientAccessService::class)
            ->accessibleVaccinations(Auth::user())
            ->with('enfant')
            ->findOrFail($id);
        $this->authorize('view', $vaccination);

        return response()->json($vaccination, Response::HTTP_OK);
    }

    public function edit(Vaccination $vaccination)
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function update(UpdateVaccinationRequest $request, $id)
    {
        $vaccination = app(PatientAccessService::class)
            ->accessibleVaccinations(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $vaccination);

        $vaccination->update($request->validated());

        return response()->json($vaccination->fresh(), Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $vaccination = app(PatientAccessService::class)
            ->accessibleVaccinations(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $vaccination);

        return response()->json([
            'message' => 'La suppression d’une vaccination n’est pas autorisée.',
        ], Response::HTTP_FORBIDDEN);
    }

    public function vaccinationsByEnfant($enfant_id)
    {
        $this->authorize('viewAny', Vaccination::class);
        $access = app(PatientAccessService::class);
        $enfant = $access->accessibleChildren(Auth::user())->findOrFail($enfant_id);
        $this->authorize('view', $enfant);

        $vaccinations = $access->accessibleVaccinations(Auth::user())
            ->where('enfant_id', $enfant->getKey())
            ->get();

        return response()->json([
            'vaccinations' => $vaccinations,
        ], Response::HTTP_OK);
    }
}
