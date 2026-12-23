<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\BadienGox;
use App\Models\Patiente;
use App\Models\SageFemme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginField = filter_var($validated['login'], FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'telephone';
        $token = auth()->attempt([
            $loginField => $validated['login'],
            'password' => $validated['password'],
        ]);

        if (!$token) {
            return response()->json(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        $user = auth()->user();
        if (!$user->is_active) {
            auth('api')->logout();

            return response()->json(['error' => 'Ce compte doit être activé avant la connexion.'], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'message' => 'Connexion réussie',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'prenom' => $user->prenom,
                'nom' => $user->nom,
                'email' => $user->email,
                'telephone' => $user->telephone,
                'adresse' => $user->adresse,
                'photo' => $user->photo,
                'roles' => $user->getRoleNames(),
            ],
        ], Response::HTTP_OK);
    }

    public function logout(Request $request)
    {
        try {
            JWTAuth::parseToken()->invalidate();

            return response()->json(['message' => 'Successfully logged out'], Response::HTTP_OK);
        } catch (JWTException) {
            return response()->json(['error' => 'Failed to logout'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'prenom' => ['sometimes', 'required', 'string', 'max:255'],
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'adresse' => ['sometimes', 'nullable', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'telephone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'telephone')->ignore($user->getKey()),
            ],
            'photo' => ['sometimes', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'old_password' => ['required_with:password', 'string'],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
        ]);

        $passwordChanged = false;
        if (isset($validated['password'])) {
            if (!Hash::check($validated['old_password'], $user->password)) {
                return response()->json([
                    'error' => 'L’ancien mot de passe est incorrect.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            $user->password = Hash::make($validated['password']);
            $user->auth_version = (int) ($user->auth_version ?? 0) + 1;
            $passwordChanged = true;
        }

        $user->fill(collect($validated)->only([
            'prenom', 'nom', 'adresse', 'email', 'telephone',
        ])->all());

        $oldPhoto = $user->photo;
        $newPhoto = null;
        if (isset($validated['photo'])) {
            $newPhoto = Storage::disk('private')->putFile('profile-photos', $validated['photo']);
            $user->photo = $newPhoto;
        }

        try {
            $user->save();
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                Storage::disk('private')->delete($newPhoto);
            }
            throw $exception;
        }

        if ($newPhoto !== null && is_string($oldPhoto) && str_starts_with($oldPhoto, 'profile-photos/')) {
            if (!Storage::disk('private')->delete($oldPhoto)) {
                Log::warning('profile.photo.old_file_cleanup_failed', ['user_id' => $user->getKey()]);
            }
        }

        return response()->json([
            'message' => 'Profil mis à jour avec succès',
            'password_changed' => $passwordChanged,
            'user' => [
                'id' => $user->id,
                'prenom' => $user->prenom,
                'nom' => $user->nom,
                'email' => $user->email,
                'adresse' => $user->adresse,
                'telephone' => $user->telephone,
                'photo' => $user->photo,
                'roles' => $user->getRoleNames(),
            ],
        ], Response::HTTP_OK);
    }

    public function getUserProfile()
    {
        $user = auth()->user();
        $roles = $user->getRoleNames();
        if ($roles->count() !== 1) {
            return response()->json([
                'error' => 'Profil indisponible pour ce compte.',
            ], Response::HTTP_FORBIDDEN);
        }

        $userData = [
            'id' => $user->id,
            'prenom' => $user->prenom,
            'nom' => $user->nom,
            'email' => $user->email,
            'telephone' => $user->telephone,
            'adresse' => $user->adresse,
            'photo' => $user->photo,
        ];

        $profile = match ($roles->first()) {
            'sage-femme' => SageFemme::query()->where('user_id', $user->id)->first(),
            'patiente' => Patiente::query()->where('user_id', $user->id)->first(),
            'badiene-gox' => BadienGox::query()->where('user_id', $user->id)->first(),
            'admin' => Admin::query()->where('user_id', $user->id)->first(),
            default => null,
        };

        if ($profile === null) {
            return response()->json([
                'error' => 'Profil indisponible pour ce compte.',
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json(['user' => $userData, 'profil' => $profile], Response::HTTP_OK);
    }
}
