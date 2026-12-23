<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_photo_upload_is_private_and_owner_can_fetch_it_through_authenticated_route(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $owner = $this->createUser();

        $this->actingAs($owner, 'api')
            ->withHeader('Accept', 'application/json')
            ->post('/api/profil', [
                'photo' => UploadedFile::fake()->createWithContent('avatar.png', $this->pngBytes()),
            ])
            ->assertOk();

        $storedPath = $owner->fresh()->photo;
        $this->assertStringStartsWith('profile-photos/', $storedPath);
        $this->assertTrue(Storage::disk('private')->exists($storedPath));
        $this->assertFalse(Storage::disk('public')->exists($storedPath));

        $this->get('/api/users/'.$owner->getKey().'/photo')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_profile_photo_route_rejects_anonymous_and_unrelated_users(): void
    {
        Storage::fake('private');
        $owner = $this->createUser(['photo' => 'profile-photos/synthetic.png']);
        $otherUser = $this->createUser();
        Storage::disk('private')->put('profile-photos/synthetic.png', $this->pngBytes());

        $this->get('/api/users/'.$owner->getKey().'/photo')->assertUnauthorized();
        $this->actingAs($otherUser, 'api')
            ->get('/api/users/'.$owner->getKey().'/photo')
            ->assertForbidden();
    }

    public function test_profile_photo_route_rejects_unsafe_paths_and_non_image_content(): void
    {
        Storage::fake('private');
        $owner = $this->createUser(['photo' => 'profile-photos/../outside.png']);

        $this->actingAs($owner, 'api')
            ->get('/api/users/'.$owner->getKey().'/photo')
            ->assertNotFound();

        $owner->forceFill(['photo' => 'profile-photos/not-an-image.png'])->save();
        Storage::disk('private')->put('profile-photos/not-an-image.png', 'synthetic plain text');

        $this->get('/api/users/'.$owner->getKey().'/photo')->assertNotFound();
    }

    public function test_profile_photo_upload_rejects_non_images_and_files_over_two_megabytes(): void
    {
        Storage::fake('private');
        $owner = $this->createUser();
        $this->actingAs($owner, 'api')->withHeader('Accept', 'application/json');

        $this->post('/api/profil', [
            'photo' => UploadedFile::fake()->createWithContent('not-an-image.txt', 'synthetic text'),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');

        $oversizedPng = $this->pngBytes().str_repeat("\0", 2 * 1024 * 1024);
        $this->post('/api/profil', [
            'photo' => UploadedFile::fake()->createWithContent('large.png', $oversizedPng),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->assertSame(null, $owner->fresh()->photo);
    }

    private function createUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'prenom' => 'Synthetic',
            'nom' => 'Profile',
            'email' => null,
            'telephone' => random_int(740000000, 749999999),
            'adresse' => 'Adresse fictive',
            'password' => 'synthetic-profile-password',
        ], $attributes));
    }

    private function pngBytes(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/HyoAAAAASUVORK5CYII=',
            true,
        );
    }
}
