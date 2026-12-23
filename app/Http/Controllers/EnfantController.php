<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEnfantRequest;
use App\Http\Requests\UpdateEnfantRequest;
use App\Models\Enfant;
use App\Services\EnfantService;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnfantController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Enfant::class);

        $enfants = app(PatientAccessService::class)
            ->accessibleChildren(Auth::user())
            ->with('accouchement.grossesse.patiente.user')
            ->get();

        return response()->json(['Liste_des_enfants' => $enfants], Response::HTTP_OK);
    }

    public function create()
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function store(StoreEnfantRequest $request)
    {
        $validated = $request->validated();
        $accouchement = app(PatientAccessService::class)
            ->accessibleDeliveries(Auth::user())
            ->findOrFail($validated['accouchement_id']);
        $this->authorize('create', [Enfant::class, $accouchement]);

        if (!$accouchement->date) {
            return response()->json([
                'message' => 'La date de l’accouchement est requise.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $data = [
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'lieu_naissance' => $validated['lieu_naissance'],
            'sexe' => $validated['sexe'],
            'accouchement_id' => $accouchement->getKey(),
            // The delivery record is the source for the child's birth date.
            'date_naissance' => $accouchement->date,
        ];

        try {
            $enfant = DB::transaction(function () use ($data) {
                $enfant = Enfant::query()->create($data);
                EnfantService::planifierVaccinations($enfant);

                return $enfant;
            });
        } catch (Throwable $exception) {
            Log::error('Child record creation failed.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Erreur lors de la création de l’enfant.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json($enfant, Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $enfant = app(PatientAccessService::class)
            ->accessibleChildren(Auth::user())
            ->with('accouchement.grossesse.patiente.user')
            ->findOrFail($id);
        $this->authorize('view', $enfant);

        return response()->json($enfant, Response::HTTP_OK);
    }

    public function edit(Enfant $enfant)
    {
        // API resource compatibility; no data is returned by this endpoint.
    }

    public function update(UpdateEnfantRequest $request, $id)
    {
        $enfant = app(PatientAccessService::class)
            ->accessibleChildren(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $enfant);

        $enfant->update($request->validated());

        return response()->json($enfant->fresh(), Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $enfant = app(PatientAccessService::class)
            ->accessibleChildren(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $enfant);

        return response()->json([
            'message' => 'La suppression d’un enfant n’est pas autorisée.',
        ], Response::HTTP_FORBIDDEN);
    }
}
