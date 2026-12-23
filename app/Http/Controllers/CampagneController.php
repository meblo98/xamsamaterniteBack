<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCampagneRequest;
use App\Http\Requests\UpdateCampagneRequest;
use App\Models\Campagne;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class CampagneController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Campagne::class);

        $campagnes = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->get()
            ->map(fn (Campagne $campagne) => $this->withImageUrl($campagne));

        return response()->json($campagnes, Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', Campagne::class);
    }

    public function store(StoreCampagneRequest $request)
    {
        $this->authorize('create', Campagne::class);
        $validated = $request->validated();
        $imagePath = Storage::disk('local')->putFile('campagnes', $validated['image']);

        $campagne = Campagne::query()->create([
            'nom' => $validated['nom'],
            'description' => $validated['description'],
            'image' => $imagePath,
            'lieu' => $validated['lieu'],
            'date_debut' => $validated['date_debut'],
            'date_fin' => $validated['date_fin'],
            'badien_gox_id' => Auth::user()->badienGox->getKey(),
        ]);

        return response()->json($this->withImageUrl($campagne), Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $campagne = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $campagne);

        return response()->json([
            'campagne' => $this->withImageUrl($campagne),
        ], Response::HTTP_OK);
    }

    public function edit($id)
    {
        $campagne = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $campagne);
    }

    public function update(UpdateCampagneRequest $request, $id)
    {
        $campagne = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $campagne);

        $validated = $request->validated();
        $startDate = $validated['date_debut'] ?? $campagne->date_debut;
        $endDate = $validated['date_fin'] ?? $campagne->date_fin;
        if (strtotime($endDate) < strtotime($startDate)) {
            throw ValidationException::withMessages([
                'date_fin' => 'La date de fin doit être postérieure ou égale à la date de début.',
            ]);
        }

        $oldImagePath = $campagne->image;
        if (isset($validated['image'])) {
            $validated['image'] = Storage::disk('local')->putFile('campagnes', $validated['image']);
        }

        $campagne->update($validated);

        if (isset($validated['image']) && $oldImagePath !== $campagne->image) {
            Storage::disk('local')->delete($oldImagePath);
        }

        return response()->json($this->withImageUrl($campagne->fresh()), Response::HTTP_OK);
    }

    public function modifier(UpdateCampagneRequest $request, $id)
    {
        return $this->update($request, $id);
    }

    public function destroy($id)
    {
        $campagne = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $campagne);
    }

    public function image($id)
    {
        $campagne = app(PatientAccessService::class)
            ->accessibleCampagnes(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $campagne);
        abort_unless(Storage::disk('local')->exists($campagne->image), Response::HTTP_NOT_FOUND);

        $response = response()->file(Storage::disk('local')->path($campagne->image));
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function withImageUrl(Campagne $campagne): array
    {
        return [...$campagne->toArray(), 'image_url' => route('campagnes.image', $campagne->getKey())];
    }
}
