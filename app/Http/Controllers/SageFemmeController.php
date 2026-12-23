<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveSageFemmeRequest;
use App\Http\Requests\StoreSageFemmeRequest;
use App\Models\SageFemme;
use App\Models\User;
use App\Services\AccountInvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SageFemmeController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', SageFemme::class);

        return response()->json([
            'sages_femmes' => SageFemme::query()
                ->where('archived', false)
                ->with('structureSante', 'user')
                ->get(),
        ], Response::HTTP_OK);
    }

    public function create()
    {
        $this->authorize('viewAny', SageFemme::class);
    }

    public function store(StoreSageFemmeRequest $request, AccountInvitationService $invitations)
    {
        $this->authorize('create', SageFemme::class);
        $invitations->assertMailTransportSafe();
        $validated = $request->validated();

        $sageFemme = DB::transaction(function () use ($validated) {
            $user = User::query()->create([
                'prenom' => $validated['prenom'],
                'nom' => $validated['nom'],
                'email' => $validated['email'],
                'telephone' => $validated['telephone'],
                'adresse' => $validated['adresse'],
                'password' => Str::random(64),
                'is_active' => false,
            ]);
            $user->assignRole('sage-femme');

            $sageFemme = SageFemme::query()->create([
                'user_id' => $user->getKey(),
                'structure_sante_id' => $validated['structure_sante_id'],
                'matricule' => $validated['matricule'],
                'archived' => false,
            ]);

            return $sageFemme;
        });

        $invitations->inviteMidwife($sageFemme, Auth::user());

        return response()->json([
            'message' => 'Sage-femme ajoutée avec succès.',
            'sage_femme' => $sageFemme->load('user', 'structureSante'),
        ], Response::HTTP_CREATED);
    }

    public function inviteAgain($id, AccountInvitationService $invitations)
    {
        $this->authorize('create', SageFemme::class);
        $invitations->assertMailTransportSafe();
        $sageFemme = SageFemme::query()->findOrFail($id);
        $invitation = $invitations->inviteMidwife($sageFemme, Auth::user());

        return response()->json([
            'message' => 'Une nouvelle invitation a été envoyée.',
            'expires_at' => $invitation->expires_at,
        ], Response::HTTP_ACCEPTED);
    }

    public function show($id)
    {
        $query = SageFemme::query();
        if (!Auth::user()->hasRole('admin')) {
            $ownId = Auth::user()->sageFemme?->getKey();
            abort_unless($ownId, Response::HTTP_FORBIDDEN);
            $query->whereKey($ownId);
        }

        $sageFemme = $query->with('user', 'structureSante')->findOrFail($id);
        $this->authorize('view', $sageFemme);

        return response()->json(['sage_femme' => $sageFemme], Response::HTTP_OK);
    }

    public function edit($id)
    {
        $this->authorize('viewAny', SageFemme::class);
        $sageFemme = SageFemme::query()->findOrFail($id);
        $this->authorize('view', $sageFemme);
    }

    public function update(Request $request, $id)
    {
        $this->authorize('viewAny', SageFemme::class);
        $sageFemme = SageFemme::query()->findOrFail($id);
        $this->authorize('update', $sageFemme);

        $validated = $request->validate([
            'prenom' => ['sometimes', 'required', 'string', 'max:255'],
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($sageFemme->user_id),
            ],
            'telephone' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'telephone')->ignore($sageFemme->user_id),
            ],
            'adresse' => ['sometimes', 'nullable', 'string', 'max:255'],
            'matricule' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('sage_femmes', 'matricule')->ignore($sageFemme->getKey()),
            ],
            'structure_sante_id' => ['sometimes', 'required', 'integer', 'exists:structure_santes,id'],
        ]);

        $sageFemme->user->update(collect($validated)->only([
            'prenom', 'nom', 'email', 'telephone', 'adresse',
        ])->all());
        $sageFemme->update(collect($validated)->only([
            'matricule', 'structure_sante_id',
        ])->all());

        return response()->json([
            'message' => 'Sage-femme mise à jour avec succès.',
            'sage_femme' => $sageFemme->fresh()->load('user', 'structureSante'),
        ], Response::HTTP_OK);
    }

    public function destroy($id)
    {
        $this->authorize('viewAny', SageFemme::class);
        $sageFemme = SageFemme::query()->findOrFail($id);
        $this->authorize('delete', $sageFemme);
    }

    public function archive(ArchiveSageFemmeRequest $request, $id)
    {
        $this->authorize('viewAny', SageFemme::class);
        $sageFemme = SageFemme::query()->findOrFail($id);
        $this->authorize('archive', $sageFemme);

        $sageFemme->update(['archived' => $request->validated('archived')]);

        return response()->json(['message' => 'Sage-femme archivée avec succès.'], Response::HTTP_OK);
    }
}
