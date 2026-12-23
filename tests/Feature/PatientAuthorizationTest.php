<?php

namespace Tests\Feature;

use App\Models\BadienGox;
use App\Models\DistrictSanitaire;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\RegionMedical;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PatientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_midwife_can_only_read_and_manage_assigned_patient_records(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $assignedPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($otherMidwife);
        $assignedPregnancy = $this->createPregnancy($assignedPatient);
        $otherPregnancy = $this->createPregnancy($otherPatient);

        $this->actingAs($midwife->user, 'api');

        $this->getJson('/api/patientes')
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_patientes')
            ->assertJsonPath('Liste_des_patientes.0.id', $assignedPatient->id);

        $this->getJson("/api/patientes/{$otherPatient->id}")->assertNotFound();
        $this->getJson("/api/grossesses/{$assignedPregnancy->id}")->assertOk();
        $this->getJson("/api/grossesses/{$otherPregnancy->id}")->assertNotFound();

        $this->putJson("/api/patientes/{$assignedPatient->id}", [
            'profession' => 'Profession mise à jour',
        ])->assertOk();
        $this->deleteJson("/api/patientes/{$assignedPatient->id}")->assertForbidden();
        $this->putJson("/api/grossesses/{$assignedPregnancy->id}", [
            'date_debut' => '2026-01-02',
            'statut' => 'en_cours',
            'date_prevue_accouchement' => '2026-10-09',
        ])->assertOk();

        $this->putJson("/api/patientes/{$otherPatient->id}", [
            'profession' => 'Profession synthétique',
        ])->assertNotFound();
    }

    public function test_patient_can_read_only_her_own_patient_and_pregnancy_records(): void
    {
        $midwife = $this->createMidwife();
        $ownPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($midwife);
        $ownPregnancy = $this->createPregnancy($ownPatient);
        $otherPregnancy = $this->createPregnancy($otherPatient);

        $this->actingAs($ownPatient->user, 'api');

        $this->getJson('/api/patientes')
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_patientes')
            ->assertJsonPath('Liste_des_patientes.0.id', $ownPatient->id);

        $this->getJson("/api/patientes/{$ownPatient->id}")->assertOk();
        $this->getJson("/api/patientes/{$otherPatient->id}")->assertNotFound();
        $this->getJson("/api/grossesses/{$ownPregnancy->id}")->assertOk();
        $this->getJson("/api/grossesses/{$otherPregnancy->id}")->assertNotFound();

        $this->putJson("/api/patientes/{$ownPatient->id}", [
            'profession' => 'Profession synthétique',
        ])->assertForbidden();
        $this->putJson("/api/grossesses/{$ownPregnancy->id}", [
            'date_debut' => '2026-01-02',
            'statut' => 'en_cours',
            'date_prevue_accouchement' => '2026-10-09',
        ])->assertForbidden();
        $this->deleteJson("/api/grossesses/{$ownPregnancy->id}")->assertForbidden();
    }

    public function test_badiene_gox_can_read_only_her_assigned_patients(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $badiene = $this->createBadiene($midwife);
        $otherBadiene = $this->createBadiene($otherMidwife);
        $assignedPatient = $this->createPatient($midwife, $badiene);
        $otherPatient = $this->createPatient($otherMidwife, $otherBadiene);

        $this->actingAs($midwife->user, 'api');
        $this->getJson("/api/patientes-badiene/{$badiene->id}")
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_patientes');

        $this->actingAs($badiene->user, 'api');

        $this->getJson('/api/patientes')
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_patientes')
            ->assertJsonPath('Liste_des_patientes.0.id', $assignedPatient->id);

        $this->getJson("/api/patientes/{$assignedPatient->id}")->assertOk();
        $this->getJson("/api/patientes/{$otherPatient->id}")->assertNotFound();
        $this->getJson("/api/patientes-badiene/{$otherPatient->badien_gox_id}")
            ->assertForbidden();
        $this->putJson("/api/patientes/{$assignedPatient->id}", [
            'profession' => 'Profession synthétique',
        ])->assertForbidden();
    }

    public function test_midwife_cannot_reassign_a_patient_to_another_midwifes_badiene(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $otherBadiene = $this->createBadiene($otherMidwife);
        $patient = $this->createPatient($midwife);

        $this->actingAs($midwife->user, 'api');

        $this->putJson("/api/patientes/{$patient->id}", [
            'badien_gox_id' => $otherBadiene->id,
        ])->assertForbidden();

        $this->assertNull($patient->fresh()->badien_gox_id);
    }

    public function test_admin_can_read_patient_records_across_assignments(): void
    {
        $admin = $this->createUser('admin');
        $firstPatient = $this->createPatient($this->createMidwife());
        $secondPatient = $this->createPatient($this->createMidwife());

        $this->actingAs($admin, 'api');

        $this->getJson('/api/patientes')
            ->assertOk()
            ->assertJsonCount(2, 'Liste_des_patientes');
        $this->getJson("/api/patientes/{$firstPatient->id}")->assertOk();
        $this->getJson("/api/patientes/{$secondPatient->id}")->assertOk();
        $this->deleteJson("/api/patientes/{$firstPatient->id}")->assertForbidden();
        $this->assertDatabaseHas('patientes', ['id' => $firstPatient->id]);
    }

    private function createUser(string $role): User
    {
        $this->sequence++;

        $user = User::query()->create([
            'prenom' => "Test{$this->sequence}",
            'nom' => "User{$this->sequence}",
            'adresse' => 'Adresse de test',
            'telephone' => 700000000 + $this->sequence,
            'password' => Hash::make('synthetic-test-password'),
        ]);

        Role::query()->firstOrCreate([
            'name' => $role,
            'guard_name' => 'api',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function createMidwife(): SageFemme
    {
        $user = $this->createUser('sage-femme');
        $region = RegionMedical::query()->create(['nom' => 'Région de test']);
        $district = DistrictSanitaire::query()->create([
            'nom' => 'District de test',
            'region_medical_id' => $region->id,
        ]);
        $structure = StructureSante::query()->create([
            'nom' => 'Structure de test',
            'district_sanitaire_id' => $district->id,
            'lieu' => 'Lieu de test',
        ]);

        return SageFemme::query()->create([
            'user_id' => $user->id,
            'structure_sante_id' => $structure->id,
            'matricule' => "TEST-{$user->id}",
        ]);
    }

    private function createBadiene(SageFemme $midwife): BadienGox
    {
        return BadienGox::query()->create([
            'user_id' => $this->createUser('badiene-gox')->id,
            'sage_femme_id' => $midwife->id,
            'adresse' => 'Adresse de test',
        ]);
    }

    private function createPatient(
        SageFemme $midwife,
        ?BadienGox $badiene = null,
    ): Patiente {
        return Patiente::query()->create([
            'lieu_de_naissance' => 'Lieu de test',
            'user_id' => $this->createUser('patiente')->id,
            'sage_femme_id' => $midwife->id,
            'badien_gox_id' => $badiene?->id,
            'date_de_naissance' => '1990-01-01',
            'profession' => 'Profession synthétique',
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
}
