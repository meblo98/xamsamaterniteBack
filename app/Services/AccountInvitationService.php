<?php

namespace App\Services;

use App\Mail\AccountInvitationMail;
use App\Models\AccountInvitation;
use App\Models\SageFemme;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AccountInvitationService
{
    public function assertMailTransportSafe(): void
    {
        abort_unless(
            app()->environment('testing') || config('mail.default') !== 'log',
            503,
            'Un transport de courriel qui ne journalise pas les messages est requis.',
        );
    }

    public function inviteMidwife(SageFemme $sageFemme, User $actor): AccountInvitation
    {
        $this->assertMailTransportSafe();

        $user = $sageFemme->user;
        abort_unless($user && $user->email, 422, 'Une adresse courriel est requise pour inviter ce compte.');
        abort_if($user->is_active, 409, 'Ce compte est déjà actif.');
        abort_unless($user->hasRole('sage-femme'), 403);

        $token = bin2hex(random_bytes(32));
        $invitation = DB::transaction(function () use ($user, $actor, $token) {
            AccountInvitation::query()
                ->where('user_id', $user->getKey())
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return AccountInvitation::query()->create([
                'user_id' => $user->getKey(),
                'created_by_user_id' => $actor->getKey(),
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(config('accounts.invitation_ttl_minutes')),
            ]);
        });

        $activationUrl = rtrim(config('app.frontend_url'), '/')
            . '/activate-account?token=' . urlencode($token);
        Mail::to($user->email)->send(new AccountInvitationMail(
            $activationUrl,
            trim($user->prenom.' '.$user->nom),
        ));
        Log::info('account.invitation.created', [
            'invitation_id' => $invitation->getKey(),
            'actor_user_id' => $actor->getKey(),
            'user_id' => $user->getKey(),
            'role' => 'sage-femme',
        ]);

        return $invitation;
    }

    public function accept(string $token, string $password): bool
    {
        $acceptedInvitationId = null;
        $accepted = DB::transaction(function () use ($token, $password, &$acceptedInvitationId) {
            $invitation = AccountInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (!$invitation
                || $invitation->consumed_at
                || $invitation->revoked_at
                || $invitation->expires_at->isPast()) {
                return false;
            }

            $user = User::query()->lockForUpdate()->find($invitation->user_id);
            if (!$user || $user->is_active || !$user->hasRole('sage-femme')) {
                return false;
            }

            $user->forceFill([
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
            $invitation->update(['consumed_at' => now()]);
            $acceptedInvitationId = $invitation->getKey();

            return true;
        });

        if ($accepted && $acceptedInvitationId !== null) {
            Log::info('account.invitation.accepted', ['invitation_id' => $acceptedInvitationId]);
        }

        return $accepted;
    }

    public function revoke(AccountInvitation $invitation, User $actor): bool
    {
        $revoked = DB::transaction(function () use ($invitation) {
            $locked = AccountInvitation::query()->lockForUpdate()->find($invitation->getKey());
            if (!$locked || $locked->consumed_at || $locked->revoked_at) {
                return false;
            }

            $locked->update(['revoked_at' => now()]);

            return true;
        });

        if ($revoked) {
            Log::info('account.invitation.revoked', [
                'invitation_id' => $invitation->getKey(),
                'actor_user_id' => $actor->getKey(),
            ]);
        }

        return $revoked;
    }
}
