<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccouchementRequest;
use App\Http\Requests\UpdateAccouchementRequest;
use App\Models\Accouchement;
use App\Models\Enfant;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccouchementController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Accouchement::class);

        $accouchements = app(PatientAccessService::class)
            ->accessibleAccouchements(Auth::user())
            ->with('grossesse.patiente.user')
            ->get();

        return response()->json(['accouchements' => $accouchements], Response::HTTP_OK);
    }

    public function create()
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function store(StoreAccouchementRequest $request)
    {
        $validated = $request->validated();
        $grossesse = app(PatientAccessService::class)
            ->accessiblePregnancies(Auth::user())
            ->findOrFail($validated['grossesse_id']);
        $this->authorize('create', [Accouchement::class, $grossesse]);

        $accouchement = Accouchement::query()->create([
            ...$validated,
            'sage_femme_id' => Auth::user()->sageFemme->getKey(),
        ]);

        return response()->json($accouchement, Response::HTTP_CREATED);
    }

    public function getAccouchementsByPatiente($patiente_id)
    {
        $this->authorize('viewAny', Accouchement::class);

        $accouchements = app(PatientAccessService::class)
            ->accessibleAccouchements(Auth::user())
            ->whereHas('grossesse', fn ($query) => $query->where('patiente_id', $patiente_id))
            ->with('grossesse.patiente')
            ->get();

        if ($accouchements->isEmpty()) {
            return response()->json([
                'message' => 'Aucun accouchement trouvé pour cette patiente.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json(['accouchements' => $accouchements], Response::HTTP_OK);
    }

    public function getAccouchementByEnfant($enfant_id)
    {
        $access = app(PatientAccessService::class);
        $enfant = $access->accessibleChildren(Auth::user())->findOrFail($enfant_id);
        $accouchement = $access->accessibleAccouchements(Auth::user())
            ->findOrFail($enfant->accouchement_id);
        $this->authorize('view', $accouchement);

        return response()->json($accouchement, Response::HTTP_OK);
    }

    public function show($id)
    {
        $accouchement = app(PatientAccessService::class)
            ->accessibleAccouchements(Auth::user())
            ->with('grossesse.patiente.user')
            ->findOrFail($id);
        $this->authorize('view', $accouchement);

        return response()->json($accouchement, Response::HTTP_OK);
    }

    public function edit(Accouchement $accouchement)
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function update(UpdateAccouchementRequest $request, $id)
    {
        $accouchement = app(PatientAccessService::class)
            ->accessibleAccouchements(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $accouchement);

        $accouchement->update($request->validated());

        return response()->json($accouchement->fresh(), Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $accouchement = app(PatientAccessService::class)
            ->accessibleAccouchements(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $accouchement);

        return response()->json([
            'message' => 'La suppression d’un accouchement n’est pas autorisée.',
        ], Response::HTTP_FORBIDDEN);
    }
}
