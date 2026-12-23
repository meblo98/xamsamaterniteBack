<?php

namespace Tests\Feature;

use App\Models\BadienGox;
use App\Models\Campagne;
use App\Models\Conseil;
use App\Models\DistrictSanitaire;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\RegionMedical;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommunityContentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_community_content_routes_require_authentication(): void
    {
        $this->getJson('/api/conseils')->assertUnauthorized();
        $this->getJson('/api/conseils/1')->assertUnauthorized();
        $this->getJson('/api/conseils/1/patiente')->assertUnauthorized();
        $this->getJson('/api/conseils/1/image')->assertUnauthorized();
        $this->postJson('/api/conseils', [])->assertUnauthorized();
        $this->putJson('/api/conseils/1', [])->assertUnauthorized();
        $this->deleteJson('/api/conseils/1')->assertUnauthorized();

        $this->getJson('/api/campagnes')->assertUnauthorized();
        $this->getJson('/api/campagnes/1')->assertUnauthorized();
        $this->getJson('/api/campagnes/1/image')->assertUnauthorized();
        $this->postJson('/api/campagnes', [])->assertUnauthorized();
        $this->postJson('/api/campagnes/1', [])->assertUnauthorized();
        $this->putJson('/api/campagnes/1', [])->assertUnauthorized();
        $this->deleteJson('/api/campagnes/1')->assertUnauthorized();
    }

    public function test_advice_is_private_to_admin_and_assigned_midwife_and_images_are_protected(): void
    {
        Storage::fake('local');
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $ownPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($otherMidwife);
        $ownPregnancy = $this->createPregnancy($ownPatient);
        $otherPregnancy = $this->createPregnancy($otherPatient);
        $ownAdvice = $this->createAdvice($ownPregnancy, $midwife);
        $otherAdvice = $this->createAdvice($otherPregnancy, $otherMidwife);
        Storage::disk('local')->put($ownAdvice->image, 'synthetic image bytes');

        $this->actingAs($midwife->user, 'api');
        $this->getJson('/api/conseils')
            ->assertOk()
            ->assertJsonCount(1, 'mes_conseils')
            ->assertJsonPath('mes_conseils.0.id', $ownAdvice->id);
        $this->getJson("/api/conseils/{$ownAdvice->id}")->assertOk();
        $this->getJson("/api/conseils/{$otherAdvice->id}")->assertNotFound();
        $this->getJson("/api/conseils/{$ownAdvice->id}/image")->assertOk();
        $this->getJson("/api/conseils/{$otherAdvice->id}/image")->assertNotFound();
        $this->getJson("/api/conseils/{$ownPatient->id}/patiente")
            ->assertOk()
            ->assertJsonCount(1, 'conseils');
        $this->getJson("/api/conseils/{$otherPatient->id}/patiente")
            ->assertOk()
            ->assertJsonCount(0, 'conseils');

        $this->putJson("/api/conseils/{$ownAdvice->id}", [
            'description' => 'Texte fictif corrigé',
            'grossesse_id' => $otherPregnancy->id,
        ])->assertOk();
        $this->assertSame($ownPregnancy->id, $ownAdvice->fresh()->grossesse_id);
        $this->deleteJson("/api/conseils/{$ownAdvice->id}")->assertForbidden();

        $this->post('/api/conseils', [
            'description' => 'Conseil fictif',
            'image' => $this->fakeImage(),
            'grossesse_id' => $ownPregnancy->id,
        ])->assertCreated();
        $this->post('/api/conseils', [
            'description' => 'Hors périmètre',
            'image' => $this->fakeImage(),
            'grossesse_id' => $otherPregnancy->id,
        ])->assertNotFound();

        $this->actingAs($ownPatient->user, 'api');
        $this->getJson('/api/conseils')->assertForbidden();
        $this->getJson("/api/conseils/{$ownAdvice->id}")->assertNotFound();
        $this->getJson("/api/conseils/{$ownAdvice->id}/image")->assertNotFound();
    }

    public function test_campaigns_are_internal_to_admin_and_authors_until_visibility_is_modeled(): void
    {
        Storage::fake('local');
        $midwife = $this->createMidwife();
        $firstBadiene = $this->createBadiene($midwife);
        $secondBadiene = $this->createBadiene($midwife);
        $ownCampaign = $this->createCampaign($firstBadiene);
        $otherCampaign = $this->createCampaign($secondBadiene);
        Storage::disk('local')->put($ownCampaign->image, 'synthetic campaign image');

        $this->actingAs($firstBadiene->user, 'api');
        $this->getJson('/api/campagnes')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ownCampaign->id);
        $this->getJson("/api/campagnes/{$ownCampaign->id}")->assertOk();
        $this->getJson("/api/campagnes/{$ownCampaign->id}/image")->assertOk();
        $this->getJson("/api/campagnes/{$otherCampaign->id}")->assertNotFound();
        $this->getJson("/api/campagnes/{$otherCampaign->id}/image")->assertNotFound();

        $this->postJson("/api/campagnes/{$ownCampaign->id}", [
            'description' => 'Campagne fictive mise à jour',
            'badien_gox_id' => $secondBadiene->id,
        ])->assertOk();
        $this->assertSame($firstBadiene->id, $ownCampaign->fresh()->badien_gox_id);
        $this->deleteJson("/api/campagnes/{$ownCampaign->id}")->assertForbidden();

        $this->post('/api/campagnes', [
            'nom' => 'Campagne fictive',
            'description' => 'Contenu synthétique sans conseil médical.',
            'image' => $this->fakeImage(),
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-12-01',
            'date_fin' => '2026-12-02',
        ])->assertCreated();

        $patient = $this->createPatient($midwife);
        $this->actingAs($patient->user, 'api');
        $this->getJson('/api/campagnes')->assertForbidden();

        $admin = $this->createUser('admin');
        $this->actingAs($admin, 'api');
        $this->getJson('/api/campagnes')->assertOk()->assertJsonCount(3);
        $this->putJson("/api/campagnes/{$ownCampaign->id}", [
            'description' => 'Mutation admin refusée',
        ])->assertForbidden();
        $this->deleteJson("/api/campagnes/{$ownCampaign->id}")->assertForbidden();
    }

    private function createUser(string $role): User
    {
        $this->sequence++;
        $user = User::query()->create([
            'prenom' => "Test{$this->sequence}",
            'nom' => "User{$this->sequence}",
            'adresse' => 'Adresse fictive',
            'telephone' => 720000000 + $this->sequence,
            'password' => Hash::make('synthetic-test-password'),
        ]);

        Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'api']);
        $user->assignRole($role);

        return $user;
    }

    private function createMidwife(): SageFemme
    {
        $user = $this->createUser('sage-femme');
        $region = RegionMedical::query()->create(['nom' => "Région {$user->id}"]);
        $district = DistrictSanitaire::query()->create([
            'nom' => "District {$user->id}",
            'region_medical_id' => $region->id,
        ]);
        $structure = StructureSante::query()->create([
            'nom' => "Structure {$user->id}",
            'district_sanitaire_id' => $district->id,
            'lieu' => 'Lieu fictif',
        ]);

        return SageFemme::query()->create([
            'user_id' => $user->id,
            'structure_sante_id' => $structure->id,
            'matricule' => "COM-{$user->id}",
        ]);
    }

    private function createBadiene(SageFemme $midwife): BadienGox
    {
        return BadienGox::query()->create([
            'user_id' => $this->createUser('badiene-gox')->id,
            'sage_femme_id' => $midwife->id,
            'adresse' => 'Adresse fictive',
        ]);
    }

    private function createPatient(SageFemme $midwife): Patiente
    {
        return Patiente::query()->create([
            'lieu_de_naissance' => 'Lieu fictif',
            'user_id' => $this->createUser('patiente')->id,
            'sage_femme_id' => $midwife->id,
            'date_de_naissance' => '1990-01-01',
            'profession' => 'Profession fictive',
        ]);
    }

    private function createPregnancy(Patiente $patient): Grossesse
    {
        return Grossesse::query()->create([
            'patiente_id' => $patient->id,
            'date_debut' => '2026-01-01',
            'date_prevue_accouchement' => '2026-10-08',
        ]);
    }

    private function createAdvice(Grossesse $pregnancy, SageFemme $midwife): Conseil
    {
        return Conseil::query()->create([
            'description' => 'Conseil fictif sans protocole médical.',
            'image' => "conseils/synthetic-{$pregnancy->id}.jpg",
            'grossesse_id' => $pregnancy->id,
            'sage_femme_id' => $midwife->id,
        ]);
    }

    private function createCampaign(BadienGox $badiene): Campagne
    {
        return Campagne::query()->create([
            'nom' => 'Campagne fictive',
            'description' => 'Description synthétique.',
            'image' => "campagnes/synthetic-{$badiene->id}.jpg",
            'lieu' => 'Lieu fictif',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-02',
            'badien_gox_id' => $badiene->id,
        ]);
    }

    private function fakeImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'synthetic.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg=='),
        );
    }
}
