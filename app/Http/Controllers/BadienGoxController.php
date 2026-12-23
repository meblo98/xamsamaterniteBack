<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBadienGoxRequest;
use App\Http\Requests\UpdateBadienGoxRequest;
use App\Models\BadienGox;
use App\Models\User;
use App\Services\PatientAccessService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use App\Mail\BadieneGoxCreated;

class BadienGoxController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', BadienGox::class);

        $badieneGoxes = app(PatientAccessService::class)
            ->accessibleBadienGoxes(Auth::user())
            ->with('user')
            ->get();

        return response()->json(['Liste_BadieneGox' => $badieneGoxes], Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', BadienGox::class);
    }

    public function store(StoreBadienGoxRequest $request)
    {
        $this->authorize('create', BadienGox::class);
        $validated = $request->validated();
        $password = Str::random(32);

        [$badieneGox, $user] = DB::transaction(function () use ($validated, $password) {
            $user = User::query()->create([
                'prenom' => $validated['prenom'],
                'nom' => $validated['nom'],
                'email' => $validated['email'] ?? null,
                'adresse' => $validated['adresse'],
                'telephone' => $validated['telephone'],
                'password' => Hash::make($password),
            ]);
            $user->assignRole('badiene-gox');

            $badieneGox = BadienGox::query()->create([
                'user_id' => $user->getKey(),
                'sage_femme_id' => Auth::user()->sageFemme->getKey(),
                'adresse' => $validated['adresse'],
            ]);

            return [$badieneGox, $user];
        });

        if ($user->email) {
            Mail::to($user->email)->send(new BadieneGoxCreated($badieneGox, $password));
        }

        return response()->json([
            'message' => 'Badiène Gox créée avec succès.',
            'badiene_gox' => $badieneGox,
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $badieneGox = app(PatientAccessService::class)
            ->accessibleBadienGoxes(Auth::user())
            ->with('user')
            ->findOrFail($id);
        $this->authorize('view', $badieneGox);

        return response()->json(['badiene_gox' => $badieneGox], Response::HTTP_OK);
    }

    public function edit($id)
    {
        $badieneGox = app(PatientAccessService::class)
            ->accessibleBadienGoxes(Auth::user())
            ->findOrFail($id);
        $this->authorize('view', $badieneGox);
    }

    public function update(UpdateBadienGoxRequest $request, $id)
    {
        $badieneGox = app(PatientAccessService::class)
            ->accessibleBadienGoxes(Auth::user())
            ->findOrFail($id);
        $this->authorize('update', $badieneGox);

        $validated = $request->validated();
        DB::transaction(function () use ($badieneGox, $validated) {
            $badieneGox->user->update(collect($validated)->only([
                'prenom',
                'nom',
                'telephone',
            ])->all());

            if (array_key_exists('adresse', $validated)) {
                $badieneGox->update(['adresse' => $validated['adresse']]);
                $badieneGox->user->update(['adresse' => $validated['adresse']]);
            }
        });

        return response()->json([
            'message' => 'Badiène Gox mise à jour avec succès.',
            'badiene_gox' => $badieneGox->fresh(),
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $badieneGox = app(PatientAccessService::class)
            ->accessibleBadienGoxes(Auth::user())
            ->findOrFail($id);
        $this->authorize('delete', $badieneGox);
    }
}
