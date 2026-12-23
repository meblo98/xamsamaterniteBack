<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStructureSanteRequest;
use App\Http\Requests\UpdateStructureSanteRequest;
use App\Models\StructureSante;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StructureSanteController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', StructureSante::class);

        $query = StructureSante::query();
        if (Auth::user()->hasRole('sage-femme')) {
            $structureId = Auth::user()->sageFemme?->structure_sante_id;
            $query->whereKey($structureId ?? 0);
        }

        return response()->json([
            'structures_sante' => $query->get(),
        ], Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', StructureSante::class);
    }

    public function store(StoreStructureSanteRequest $request)
    {
        $this->authorize('create', StructureSante::class);
        $structureSante = StructureSante::query()->create($request->validated());

        return response()->json([
            'message' => 'Structure de santé créée avec succès.',
            'structure_sante' => $structureSante,
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $this->authorize('viewAny', StructureSante::class);
        $query = StructureSante::query();
        if (Auth::user()->hasRole('sage-femme')) {
            $query->whereKey(Auth::user()->sageFemme?->structure_sante_id ?? 0);
        }

        $structureSante = $query->findOrFail($id);
        $this->authorize('view', $structureSante);

        return response()->json(['structure_sante' => $structureSante], Response::HTTP_OK);
    }

    public function edit($id)
    {
        $this->authorize('viewAny', StructureSante::class);
        $structureSante = $this->accessibleStructures()->findOrFail($id);
        $this->authorize('view', $structureSante);
    }

    public function update(UpdateStructureSanteRequest $request, $id)
    {
        $this->authorize('viewAny', StructureSante::class);
        $structureSante = $this->accessibleStructures()->findOrFail($id);
        $this->authorize('update', $structureSante);
        $structureSante->update($request->validated());

        return response()->json([
            'message' => 'Structure de santé mise à jour avec succès.',
            'structure_sante' => $structureSante->fresh(),
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $this->authorize('viewAny', StructureSante::class);
        $structureSante = $this->accessibleStructures()->findOrFail($id);
        $this->authorize('delete', $structureSante);
    }

    private function accessibleStructures()
    {
        $query = StructureSante::query();
        if (Auth::user()->hasRole('sage-femme')) {
            $query->whereKey(Auth::user()->sageFemme?->structure_sante_id ?? 0);
        } elseif (!Auth::user()->hasRole('admin')) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }
}
