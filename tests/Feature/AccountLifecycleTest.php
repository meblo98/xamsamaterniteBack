<?php

namespace Tests\Feature;

use App\Mail\AccountInvitationMail;
use App\Models\AccountInvitation;
use App\Models\DistrictSanitaire;
use App\Models\RegionMedical;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_admin_invitation_is_hashed_one_time_and_activates_a_professional(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin');
        Role::query()->firstOrCreate(['name' => 'sage-femme', 'guard_name' => 'api']);
        $structure = $this->createStructure();
        $this->actingAs($admin, 'api');

        $response = $this->postJson('/api/sages-femmes', [
            'prenom' => 'Sage',
            'nom' => 'Synthétique',
            'email' => 'midwife.synthetic@example.test',
            'telephone' => '700100001',
            'adresse' => 'Adresse fictive',
            'structure_sante_id' => $structure->getKey(),
            'matricule' => 'SF-INVITE-SYNTHETIC',
        ])->assertCreated();

        $user = User::query()->findOrFail($response->json('sage_femme.user.id'));
        $this->assertFalse($user->is_active);
        $user->forceFill(['password' => 'synthetic-initial-password'])->save();
        $this->postJson('/api/login', [
            'login' => $user->email,
            'password' => 'synthetic-initial-password',
        ])->assertForbidden();

        $token = null;
        Mail::assertSent(AccountInvitationMail::class, function (AccountInvitationMail $mail) use (&$token) {
            parse_str((string) parse_url($mail->activationUrl, PHP_URL_QUERY), $query);
            $token = $query['token'] ?? null;

            return $token !== null;
        });

        $invitation = AccountInvitation::query()->where('user_id', $user->getKey())->firstOrFail();
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);

        $this->postJson('/api/invitations/accept', [
            'token' => $token,
            'password' => 'synthetic-activated-password',
            'password_confirmation' => 'synthetic-activated-password',
        ])->assertOk();
        $this->assertTrue($user->fresh()->is_active);

        $this->postJson('/api/login', [
            'login' => $user->email,
            'password' => 'synthetic-activated-password',
        ])->assertOk();
        $this->postJson('/api/invitations/accept', [
            'token' => $token,
            'password' => 'synthetic-reused-password',
            'password_confirmation' => 'synthetic-reused-password',
        ])->assertUnprocessable();
    }

    public function test_expired_and_revoked_invitations_cannot_be_accepted(): void
    {
        Mail::fake();
        config(['accounts.invitation_ttl_minutes' => 5]);
        Carbon::setTestNow('2026-12-23 12:00:00');
        $admin = $this->createUser('admin');
        $midwife = $this->createMidwife(false);
        $service = app(\App\Services\AccountInvitationService::class);
        $invitation = $service->inviteMidwife($midwife, $admin);
        $token = $this->invitationToken();

        Carbon::setTestNow('2026-12-23 12:06:00');
        $this->postJson('/api/invitations/accept', [
            'token' => $token,
            'password' => 'synthetic-expired-password',
            'password_confirmation' => 'synthetic-expired-password',
        ])->assertUnprocessable();

        Carbon::setTestNow('2026-12-23 13:00:00');
        $secondMidwife = $this->createMidwife(false);
        $secondInvitation = $service->inviteMidwife($secondMidwife, $admin);
        $secondToken = $this->invitationToken();
        $this->actingAs($admin, 'api')
            ->deleteJson('/api/account-invitations/'.$secondInvitation->getKey())
            ->assertNoContent();
        $this->postJson('/api/invitations/accept', [
            'token' => $secondToken,
            'password' => 'synthetic-revoked-password',
            'password_confirmation' => 'synthetic-revoked-password',
        ])->assertUnprocessable();

        Carbon::setTestNow();
        $this->assertNotNull($invitation->fresh()->expires_at);
    }

    public function test_password_reset_is_non_enumerating_one_time_and_revokes_existing_jwts(): void
    {
        Notification::fake();
        $user = $this->createUser('sage-femme', [
            'email' => 'reset.synthetic@example.test',
            'password' => 'synthetic-old-password',
            'is_active' => true,
        ]);
        $inactiveUser = $this->createUser('sage-femme', [
            'email' => 'inactive-reset.synthetic@example.test',
            'is_active' => false,
        ]);

        $existing = $this->postJson('/api/password/forgot', ['email' => $user->email])->assertOk();
        $unknown = $this->postJson('/api/password/forgot', ['email' => 'unknown.synthetic@example.test'])->assertOk();
        $inactive = $this->postJson('/api/password/forgot', ['email' => $inactiveUser->email])->assertOk();
        $this->assertSame($existing->json('message'), $unknown->json('message'));
        $this->assertSame($existing->json('message'), $inactive->json('message'));
        Notification::assertNotSentTo($inactiveUser, ResetPassword::class);

        $resetToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$resetToken) {
            $resetToken = $notification->token;

            return true;
        });

        $login = $this->postJson('/api/login', [
            'login' => $user->email,
            'password' => 'synthetic-old-password',
        ])->assertOk();
        $oldToken = $login->json('token');

        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'synthetic-new-password',
            'password_confirmation' => 'synthetic-new-password',
        ])->assertOk();

        $this->withToken($oldToken)->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/login', [
            'login' => $user->email,
            'password' => 'synthetic-new-password',
        ])->assertOk();
        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'synthetic-reused-password',
            'password_confirmation' => 'synthetic-reused-password',
        ])->assertUnprocessable();
    }

    public function test_password_reset_tokens_expire(): void
    {
        Notification::fake();
        config(['auth.passwords.users.expire' => 1]);
        Carbon::setTestNow('2026-12-23 12:00:00');
        $user = $this->createUser('sage-femme', [
            'email' => 'expired-reset.synthetic@example.test',
            'is_active' => true,
        ]);
        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertOk();

        $resetToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$resetToken) {
            $resetToken = $notification->token;

            return true;
        });

        Carbon::setTestNow('2026-12-23 12:02:00');
        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'synthetic-expired-reset-password',
            'password_confirmation' => 'synthetic-expired-reset-password',
        ])->assertUnprocessable();
        Carbon::setTestNow();
    }

    public function test_cors_only_allows_the_configured_frontend_without_credentials(): void
    {
        $allowed = $this->call('OPTIONS', '/api/login', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);
        $allowed->assertNoContent();
        $this->assertSame('http://localhost:5173', $allowed->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($allowed->headers->get('Access-Control-Allow-Credentials'));

        $denied = $this->call('OPTIONS', '/api/login', [], [], [], [
            'HTTP_ORIGIN' => 'https://unexpected.example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
        $this->assertSame('http://localhost:5173', $denied->headers->get('Access-Control-Allow-Origin'));
    }

    private function invitationToken(): string
    {
        $token = null;
        Mail::assertSent(AccountInvitationMail::class, function (AccountInvitationMail $mail) use (&$token) {
            parse_str((string) parse_url($mail->activationUrl, PHP_URL_QUERY), $query);
            $token = $query['token'] ?? null;

            return $token !== null;
        });

        return $token;
    }

    private function createUser(string $role, array $overrides = []): User
    {
        $this->sequence++;
        Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'api']);
        $user = User::query()->create(array_merge([
            'prenom' => 'Test'.$this->sequence,
            'nom' => 'Synthetic',
            'email' => null,
            'telephone' => 700200000 + $this->sequence,
            'adresse' => 'Adresse fictive',
            'password' => Hash::make('synthetic-test-password'),
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function createStructure(): StructureSante
    {
        $region = RegionMedical::query()->create(['nom' => 'Région synthétique']);
        $district = DistrictSanitaire::query()->create([
            'nom' => 'District synthétique',
            'region_medical_id' => $region->getKey(),
        ]);

        return StructureSante::query()->create([
            'nom' => 'Structure synthétique',
            'district_sanitaire_id' => $district->getKey(),
            'lieu' => 'Lieu synthétique',
        ]);
    }

    private function createMidwife(bool $active = true): SageFemme
    {
        $user = $this->createUser('sage-femme', [
            'email' => 'midwife'.$this->sequence.'@example.test',
            'is_active' => $active,
        ]);
        $structure = $this->createStructure();

        return SageFemme::query()->create([
            'user_id' => $user->getKey(),
            'structure_sante_id' => $structure->getKey(),
            'matricule' => 'SF-'.$user->getKey(),
            'archived' => false,
        ]);
    }
}
