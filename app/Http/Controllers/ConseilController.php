<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConseilRequest;
use App\Http\Requests\UpdateConseilRequest;
use App\Models\Conseil;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ConseilController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Conseil::class);

        $conseils = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->get()
            ->map(fn (Conseil $conseil) => $this->withImageUrl($conseil));

        return response()->json(['mes_conseils' => $conseils], Response::HTTP_OK);
    }

    public function getConseilsForPatiente($id)
    {
        $this->authorize('viewAny', Conseil::class);

        $conseils = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->whereHas('grossesse', fn ($query) => $query->where('patiente_id', $id))
            ->get()
            ->map(fn (Conseil $conseil) => $this->withImageUrl($conseil));

        return response()->json(['conseils' => $conseils], Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', Conseil::class);
    }

    public function store(StoreConseilRequest $request)
    {
        $validated = $request->validated();
        $grossesse = app(PatientAccessService::class)
            ->accessiblePregnancies(Auth::user())
            ->findOrFail($validated['grossesse_id']);
        $this->authorize('create', [Conseil::class, $grossesse]);

        $imagePath = Storage::disk('local')->putFile('conseils', $validated['image']);
        $conseil = Conseil::query()->create([
            'description' => $validated['description'],
            'image' => $imagePath,
            'sage_femme_id' => Auth::user()->sageFemme->getKey(),
            'grossesse_id' => $grossesse->getKey(),
        ]);

        return response()->json($this->withImageUrl($conseil), Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $conseil = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $conseil);

        return response()->json($this->withImageUrl($conseil), Response::HTTP_OK);
    }

    public function edit(Conseil $conseil)
    {
        $this->authorize('viewAny', Conseil::class);
    }

    public function update(UpdateConseilRequest $request, $id)
    {
        $conseil = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $conseil);

        $validated = $request->validated();
        $oldImagePath = $conseil->image;
        if (isset($validated['image'])) {
            $validated['image'] = Storage::disk('local')->putFile('conseils', $validated['image']);
        }

        $conseil->update($validated);

        if (isset($validated['image']) && $oldImagePath !== $conseil->image) {
            Storage::disk('local')->delete($oldImagePath);
        }

        return response()->json($this->withImageUrl($conseil->fresh()), Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $conseil = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $conseil);
    }

    public function image($id)
    {
        $conseil = app(PatientAccessService::class)
            ->accessibleConseils(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $conseil);
        abort_unless(Storage::disk('local')->exists($conseil->image), Response::HTTP_NOT_FOUND);

        $response = response()->file(Storage::disk('local')->path($conseil->image));
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function withImageUrl(Conseil $conseil): array
    {
        return [...$conseil->toArray(), 'image_url' => route('conseils.image', $conseil->getKey())];
    }
}
