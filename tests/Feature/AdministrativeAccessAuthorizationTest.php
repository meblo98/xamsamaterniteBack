<?php

namespace Tests\Feature;

use App\Models\DistrictSanitaire;
use App\Models\Patiente;
use App\Models\RegionMedical;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdministrativeAccessAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_only_admin_manages_sage_femme_and_structure_records(): void
    {
        Mail::fake();
        $admin = $this->createUser('admin');
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();

        $this->actingAs($admin, 'api');
        $this->getJson('/api/sages-femmes')->assertOk();
        $this->getJson('/api/structure')->assertOk();
        $this->getJson("/api/sages-femmes/{$midwife->id}")->assertOk();

        $region = RegionMedical::query()->create(['nom' => 'Région synthétique']);
        $district = DistrictSanitaire::query()->create([
            'nom' => 'District synthétique',
            'region_medical_id' => $region->id,
        ]);
        $this->postJson('/api/structure', [
            'nom' => 'Structure synthétique',
            'lieu' => 'Lieu synthétique',
            'district_sanitaire_id' => $district->id,
        ])->assertCreated();

        $this->postJson('/api/sages-femmes', [
            'prenom' => 'Sage',
            'nom' => 'Femme',
            'email' => 'sage.synthetic@example.test',
            'telephone' => '700000101',
            'adresse' => 'Adresse synthétique',
            'structure_sante_id' => $midwife->structure_sante_id,
            'matricule' => 'SF-SYNTHETIC-1',
        ])->assertCreated()
            ->assertJsonMissingPath('sage_femme.user.password');

        $this->actingAs($midwife->user, 'api');
        $this->getJson('/api/sages-femmes')->assertForbidden();
        $this->getJson("/api/sages-femmes/{$midwife->id}")->assertOk();
        $this->getJson("/api/sages-femmes/{$otherMidwife->id}")->assertNotFound();
        $this->putJson("/api/sages-femmes/{$midwife->id}", ['matricule' => 'ATTACK'])
            ->assertForbidden();
        $this->deleteJson("/api/sages-femmes/{$midwife->id}")->assertForbidden();

        $this->getJson('/api/structure')
            ->assertOk()
            ->assertJsonCount(1, 'structures_sante');
        $this->getJson("/api/structure/{$midwife->structure_sante_id}")->assertOk();
        $this->getJson("/api/structure/{$otherMidwife->structure_sante_id}")->assertNotFound();
        $this->putJson("/api/structure/{$midwife->structure_sante_id}", [
            'nom' => 'Tentative',
        ])->assertForbidden();
        $this->deleteJson("/api/structure/{$midwife->structure_sante_id}")->assertForbidden();
    }

    public function test_midwife_can_manage_only_her_badiene_groups_and_created_credentials_are_not_returned(): void
    {
        Mail::fake();
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $otherBadieneUser = $this->createUser('badiene-gox');
        $otherBadiene = \App\Models\BadienGox::query()->create([
            'user_id' => $otherBadieneUser->id,
            'sage_femme_id' => $otherMidwife->id,
            'adresse' => 'Adresse fictive',
        ]);

        $this->actingAs($midwife->user, 'api');
        $this->getJson('/api/badiene-gox')->assertOk()->assertJsonCount(0, 'Liste_BadieneGox');
        $this->getJson("/api/badiene-gox/{$otherBadiene->id}")->assertNotFound();
        $this->putJson("/api/badiene-gox/{$otherBadiene->id}", [
            'adresse' => 'Tentative synthétique',
        ])->assertNotFound();
        $this->deleteJson("/api/badiene-gox/{$otherBadiene->id}")->assertNotFound();

        $response = $this->postJson('/api/badiene-gox', [
            'prenom' => 'Badiène',
            'nom' => 'Synthétique',
            'email' => 'badiene.synthetic@example.test',
            'telephone' => '700000102',
            'adresse' => 'Adresse synthétique',
        ])->assertCreated();
        $response->assertJsonMissingPath('password');
        $response->assertJsonMissingPath('mot de passe');
        $this->assertSame(1, \App\Models\BadienGox::query()
            ->where('sage_femme_id', $midwife->id)
            ->count());

        $ownBadieneId = $response->json('badiene_gox.id');
        $this->putJson("/api/badiene-gox/{$ownBadieneId}", [
            'prenom' => 'Prénom modifié',
            'adresse' => 'Adresse modifiée',
        ])->assertOk();
        $this->deleteJson("/api/badiene-gox/{$ownBadieneId}")->assertForbidden();
    }

    public function test_profile_updates_are_self_scoped_and_ignore_role_or_foreign_keys(): void
    {
        $patient = $this->createPatient($this->createMidwife());
        $this->actingAs($patient->user, 'api');

        $this->getJson('/api/user')->assertOk()->assertJsonPath('id', $patient->user_id);
        $this->getJson('/api/user-profile')->assertOk()->assertJsonPath('profil.id', $patient->id);
        $this->postJson('/api/profil', [
            'prenom' => 'Prénom modifié',
            'role' => 'admin',
            'sage_femme_id' => 999,
            'user_id' => 999,
        ])->assertOk()
            ->assertJsonMissingPath('role');

        $this->assertSame('patiente', $patient->user->fresh()->getRoleNames()->first());
        $this->assertSame('Prénom modifié', $patient->user->fresh()->prenom);
        $this->postJson('/api/profil', [
            'password' => 'new-synthetic-password',
            'password_confirmation' => 'new-synthetic-password',
        ])->assertUnprocessable();
    }

    public function test_midwife_patient_creation_does_not_return_the_generated_password(): void
    {
        Mail::fake();
        Role::query()->firstOrCreate(['name' => 'patiente', 'guard_name' => 'api']);
        $midwife = $this->createMidwife();
        $this->actingAs($midwife->user, 'api');

        $this->postJson('/api/patientes', [
            'prenom' => 'Patiente',
            'nom' => 'Synthétique',
            'adresse' => 'Adresse fictive',
            'email' => 'patient.synthetic@example.test',
            'telephone' => 730000111,
            'lieu_de_naissance' => 'Lieu fictif',
            'date_de_naissance' => '1990-01-01',
            'profession' => 'Profession fictive',
        ])->assertCreated()
            ->assertJsonMissingPath('mot de passe')
            ->assertJsonMissingPath('password');
    }

    private function createUser(string $role): User
    {
        $this->sequence++;
        $user = User::query()->create([
            'prenom' => "Test{$this->sequence}",
            'nom' => "User{$this->sequence}",
            'adresse' => 'Adresse fictive',
            'telephone' => 730000000 + $this->sequence,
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
            'matricule' => "ADMIN-{$user->id}",
        ]);
    }

    private function createPatient(SageFemme $midwife): Patiente
    {
        $user = $this->createUser('patiente');

        return Patiente::query()->create([
            'user_id' => $user->id,
            'lieu_de_naissance' => 'Lieu fictif',
            'date_de_naissance' => '1990-01-01',
            'profession' => 'Profession fictive',
            'sage_femme_id' => $midwife->id,
        ]);
    }
}
