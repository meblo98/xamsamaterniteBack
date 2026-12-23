<?php

namespace App\Http\Controllers;

use App\Models\AccountInvitation;
use App\Models\User;
use App\Services\AccountInvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AccountLifecycleController extends Controller
{
    public function acceptInvitation(Request $request, AccountInvitationService $invitations)
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if (!$invitations->accept($validated['token'], $validated['password'])) {
            return response()->json(['message' => 'Invitation invalide, expirée ou déjà utilisée.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => 'Compte activé. Vous pouvez maintenant vous connecter.']);
    }

    public function revokeInvitation(AccountInvitation $invitation, AccountInvitationService $invitations)
    {
        abort_unless(request()->user()->hasRole('admin'), Response::HTTP_FORBIDDEN);

        if (!$invitations->revoke($invitation, request()->user())) {
            return response()->json(['message' => 'Invitation inactive ou déjà utilisée.'], Response::HTTP_CONFLICT);
        }

        return response()->noContent();
    }

    public function requestPasswordReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        if (app()->environment('testing') || config('mail.default') !== 'log') {
            $user = User::query()->where('email', $request->string('email')->toString())->first();
            if ($user?->is_active) {
                Password::sendResetLink(['email' => $user->email]);
            }
        }

        return response()->json([
            'message' => 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::reset($validated, function ($user, string $password) {
            if (!$user->is_active) {
                return;
            }

            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'auth_version' => (int) ($user->auth_version ?? 0) + 1,
            ])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Le lien de réinitialisation est invalide ou expiré.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['message' => 'Le mot de passe a été réinitialisé. Connectez-vous avec le nouveau mot de passe.']);
    }
}
