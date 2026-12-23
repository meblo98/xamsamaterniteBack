<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicFilesInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_lists_files_and_hashes_without_mutating_them(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('conseils/synthetic.jpg', 'synthetic bytes');

        $result = Artisan::call('security:inventory-public-files');
        $user = $this->createUser('photos/synthetic.png');

        $this->assertSame(0, $result);
        $this->assertTrue(Storage::disk('public')->exists('conseils/synthetic.jpg'));
        $this->assertSame('photos/synthetic.png', $user->fresh()->photo);
    }

    public function test_database_reference_scan_is_read_only_and_marks_referenced_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('photos/synthetic.png', 'synthetic bytes');
        $user = $this->createUser('photos/synthetic.png');
        $missingPhotoUser = $this->createUser('photos/missing-synthetic.png');

        $result = Artisan::call('security:inventory-public-files', ['--with-database' => true]);

        $this->assertSame(0, $result);
        $this->assertSame('photos/synthetic.png', $user->fresh()->photo);
        $this->assertSame('photos/missing-synthetic.png', $missingPhotoUser->fresh()->photo);
        $this->assertTrue(Storage::disk('public')->exists('photos/synthetic.png'));
    }

    public function test_private_media_migration_dry_run_apply_and_restore_are_reversible(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $source = 'campagnes/synthetic-campaign.jpg';
        $duplicateSource = 'campagnes/synthetic-campaign-copy.png';
        $profileSource = 'photos/synthetic-profile.png';
        Storage::disk('public')->put($source, 'synthetic campaign image bytes');
        Storage::disk('public')->put($duplicateSource, 'synthetic campaign image bytes');
        Storage::disk('public')->put($profileSource, $this->pngBytes());
        $profileUser = $this->createUser($profileSource);
        $campaignId = DB::table('campagnes')->insertGetId([
            'nom' => 'Campagne synthétique',
            'description' => 'Description fictive',
            'image' => $source,
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-01-01',
            'date_fin' => '2026-01-02',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $duplicateCampaignId = DB::table('campagnes')->insertGetId([
            'nom' => 'Campagne synthétique dupliquée',
            'description' => 'Description fictive',
            'image' => $duplicateSource,
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-01-01',
            'date_fin' => '2026-01-02',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dryRun = Artisan::call('security:migrate-public-files', ['--with-database' => true]);
        $this->assertSame(0, $dryRun);
        $this->assertSame($source, DB::table('campagnes')->where('id', $campaignId)->value('image'));
        $this->assertSame($duplicateSource, DB::table('campagnes')->where('id', $duplicateCampaignId)->value('image'));
        $this->assertSame($profileSource, $profileUser->fresh()->photo);
        $this->assertTrue(Storage::disk('public')->exists($source));
        $this->assertTrue(Storage::disk('public')->exists($profileSource));
        $this->assertSame([], Storage::disk('local')->allFiles('private-media'));

        $applied = Artisan::call('security:migrate-public-files', [
            '--with-database' => true,
            '--apply' => true,
        ]);
        $this->assertSame(0, $applied);
        $manifests = Storage::disk('local')->allFiles('private-file-migrations');
        $this->assertCount(1, $manifests);
        $batch = basename($manifests[0], '.json');

        $privatePath = DB::table('campagnes')->where('id', $campaignId)->value('image');
        $duplicatePrivatePath = DB::table('campagnes')->where('id', $duplicateCampaignId)->value('image');
        $privateProfilePath = $profileUser->fresh()->photo;
        $this->assertStringStartsWith('private-media/', $privatePath);
        $this->assertSame($privatePath, $duplicatePrivatePath);
        $this->assertStringStartsWith('private-media/', $privateProfilePath);
        $this->assertFalse(Storage::disk('public')->exists($source));
        $this->assertFalse(Storage::disk('public')->exists($duplicateSource));
        $this->assertFalse(Storage::disk('public')->exists($profileSource));
        $this->assertTrue(Storage::disk('local')->exists($privatePath));
        $this->assertTrue(Storage::disk('local')->exists($privateProfilePath));

        Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        $admin = $this->createUser('photos/admin.png');
        $admin->assignRole('admin');
        $this->actingAs($admin, 'api')
            ->getJson('/api/campagnes/'.$campaignId.'/image')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/api/users/'.$profileUser->getKey().'/photo')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $restored = Artisan::call('security:migrate-public-files', [
            '--with-database' => true,
            '--restore' => $batch,
        ]);
        $this->assertSame(0, $restored);
        $this->assertSame($source, DB::table('campagnes')->where('id', $campaignId)->value('image'));
        $this->assertSame($duplicateSource, DB::table('campagnes')->where('id', $duplicateCampaignId)->value('image'));
        $this->assertSame($profileSource, $profileUser->fresh()->photo);
        $this->assertTrue(Storage::disk('public')->exists($source));
        $this->assertTrue(Storage::disk('public')->exists($profileSource));
        $this->assertTrue(Storage::disk('local')->exists($privatePath));
    }

    public function test_interrupted_migration_restore_recovers_archived_and_committed_entries(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $firstBytes = 'synthetic interrupted file';
        $secondBytes = 'synthetic committed file';
        $firstSource = 'conseils/interrupted.jpg';
        $secondSource = 'campagnes/committed.png';
        $firstTarget = 'private-media/'.hash('sha256', $firstBytes).'.jpg';
        $secondTarget = 'private-media/'.hash('sha256', $secondBytes).'.png';
        $firstId = DB::table('campagnes')->insertGetId([
            'nom' => 'Campagne synthétique interrompue',
            'description' => 'Description fictive',
            'image' => $firstSource,
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-01-01',
            'date_fin' => '2026-01-02',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondId = DB::table('campagnes')->insertGetId([
            'nom' => 'Campagne synthétique',
            'description' => 'Description fictive',
            'image' => $secondTarget,
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-01-01',
            'date_fin' => '2026-01-02',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $batch = '12345678-1234-4234-8234-123456789abc';
        $firstArchive = 'private-file-archive/'.$batch.'/'.$firstSource;
        $secondArchive = 'private-file-archive/'.$batch.'/'.$secondSource;
        Storage::disk('local')->put($firstArchive, $firstBytes);
        Storage::disk('local')->put($secondArchive, $secondBytes);
        Storage::disk('local')->put($firstTarget, $firstBytes);
        Storage::disk('local')->put($secondTarget, $secondBytes);
        Storage::disk('local')->put('private-file-migrations/'.$batch.'.json', json_encode([
            'batch_id' => $batch,
            'status' => 'interrupted',
            'entries' => [
                [
                    'source' => $firstSource,
                    'sha256' => hash('sha256', $firstBytes),
                    'target' => $firstTarget,
                    'archive' => null,
                    'references' => [[
                        'table' => 'campagnes', 'id' => $firstId, 'column' => 'image', 'old' => $firstSource,
                    ]],
                ],
                [
                    'source' => $secondSource,
                    'sha256' => hash('sha256', $secondBytes),
                    'target' => $secondTarget,
                    'archive' => $secondArchive,
                    'references' => [[
                        'table' => 'campagnes', 'id' => $secondId, 'column' => 'image', 'old' => $secondSource,
                    ]],
                    'completed' => true,
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $result = Artisan::call('security:migrate-public-files', [
            '--with-database' => true,
            '--restore' => $batch,
        ]);

        $this->assertSame(0, $result);
        $this->assertTrue(Storage::disk('public')->exists($firstSource));
        $this->assertTrue(Storage::disk('public')->exists($secondSource));
        $this->assertSame($firstSource, DB::table('campagnes')->where('id', $firstId)->value('image'));
        $this->assertSame($secondSource, DB::table('campagnes')->where('id', $secondId)->value('image'));
        $this->assertSame('restored', json_decode(
            Storage::disk('local')->get('private-file-migrations/'.$batch.'.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        )['status']);
    }

    private function createUser(string $photo): User
    {
        return User::query()->create([
            'prenom' => 'Synthetic',
            'nom' => 'User',
            'email' => null,
            'telephone' => random_int(730000000, 739999999),
            'adresse' => 'Adresse fictive',
            'password' => 'synthetic-password',
            'photo' => $photo,
        ]);
    }

    private function pngBytes(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/HyoAAAAASUVORK5CYII=',
            true,
        );
    }
}
