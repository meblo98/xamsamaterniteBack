<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRendezVousRequest;
use App\Http\Requests\UpdateRendezVousRequest;
use App\Models\Grossesse;
use App\Models\RendezVous;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RendezVousController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', RendezVous::class);

        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->get();

        return response()->json(['Liste_des_rendez-vous' => $rendezVous], Response::HTTP_OK);
    }

    public function getRendezvousByPatiente($id)
    {
        $this->authorize('viewAny', RendezVous::class);

        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->whereHas('grossesse', fn ($query) => $query->where('patiente_id', $id))
            ->get();

        if ($rendezVous->isEmpty()) {
            return response()->json([
                'message' => 'Aucun rendez-vous trouvé pour cette patiente.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json(['mes_rv' => $rendezVous], Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', RendezVous::class);
    }

    public function store(StoreRendezVousRequest $request)
    {
        $validated = $request->validated();
        $grossesse = app(PatientAccessService::class)
            ->accessiblePregnancies(Auth::user())
            ->findOrFail($validated['grossesse_id']);
        $this->authorize('create', [RendezVous::class, $grossesse]);

        $rendezVous = RendezVous::query()->create($validated);

        return response()->json([
            'message' => 'Rendez-vous créé avec succès.',
            'rendezVous' => $rendezVous,
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $rendezVous);

        return response()->json($rendezVous, Response::HTTP_OK);
    }

    public function edit($id)
    {
        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $rendezVous);
    }

    public function update(UpdateRendezVousRequest $request, $id)
    {
        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $rendezVous);

        $rendezVous->update($request->validated());

        return response()->json([
            'message' => 'Rendez-vous mis à jour avec succès.',
            'data' => $rendezVous->fresh(),
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $rendezVous = app(PatientAccessService::class)
            ->accessibleRendezVous(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $rendezVous);

        return response()->json([
            'message' => 'La suppression d’un rendez-vous n’est pas autorisée.',
        ], Response::HTTP_FORBIDDEN);
    }
}
