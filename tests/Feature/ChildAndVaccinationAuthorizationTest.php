<?php

namespace Tests\Feature;

use App\Models\Accouchement;
use App\Models\BadienGox;
use App\Models\DistrictSanitaire;
use App\Models\Enfant;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\RegionMedical;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChildAndVaccinationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_child_and_vaccination_routes_require_authentication(): void
    {
        $this->getJson('/api/enfants')->assertUnauthorized();
        $this->getJson('/api/enfants/1')->assertUnauthorized();
        $this->postJson('/api/enfants', [])->assertUnauthorized();
        $this->putJson('/api/enfants/1', [])->assertUnauthorized();
        $this->deleteJson('/api/enfants/1')->assertUnauthorized();

        $this->getJson('/api/vaccinations')->assertUnauthorized();
        $this->getJson('/api/vaccinations/1')->assertUnauthorized();
        $this->getJson('/api/vaccinations/enfant/1')->assertUnauthorized();
        $this->postJson('/api/vaccinations', [])->assertUnauthorized();
        $this->putJson('/api/vaccinations/1', [])->assertUnauthorized();
        $this->deleteJson('/api/vaccinations/1')->assertUnauthorized();
    }

    public function test_midwife_lists_and_opens_only_children_and_vaccinations_in_delivery_scope(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $child = $this->createChild($this->createDelivery($this->createPatient($midwife), $midwife));
        $otherChild = $this->createChild(
            $this->createDelivery($this->createPatient($otherMidwife), $otherMidwife),
        );
        $vaccination = $this->createVaccination($child);
        $otherVaccination = $this->createVaccination($otherChild);

        $this->actingAs($midwife->user, 'api');

        $this->getJson('/api/enfants')
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_enfants')
            ->assertJsonPath('Liste_des_enfants.0.id', $child->id);
        $this->getJson("/api/enfants/{$child->id}")->assertOk();
        $this->getJson("/api/enfants/{$otherChild->id}")->assertNotFound();

        $this->getJson('/api/vaccinations')
            ->assertOk()
            ->assertJsonCount(1, 'Liste des vaccinations')
            ->assertJsonPath('Liste des vaccinations.0.id', $vaccination->id);
        $this->getJson("/api/vaccinations/{$vaccination->id}")->assertOk();
        $this->getJson("/api/vaccinations/{$otherVaccination->id}")->assertNotFound();
        $this->getJson("/api/vaccinations/enfant/{$child->id}")
            ->assertOk()
            ->assertJsonCount(1, 'vaccinations');
        $this->getJson("/api/vaccinations/enfant/{$otherChild->id}")->assertNotFound();
    }

    public function test_patient_can_view_only_her_child_and_cannot_read_vaccination_records(): void
    {
        $midwife = $this->createMidwife();
        $ownPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($midwife);
        $ownChild = $this->createChild($this->createDelivery($ownPatient, $midwife));
        $otherChild = $this->createChild($this->createDelivery($otherPatient, $midwife));
        $vaccination = $this->createVaccination($ownChild);

        $this->actingAs($ownPatient->user, 'api');

        $this->getJson('/api/enfants')
            ->assertOk()
            ->assertJsonCount(1, 'Liste_des_enfants')
            ->assertJsonPath('Liste_des_enfants.0.id', $ownChild->id);
        $this->getJson("/api/enfants/{$ownChild->id}")->assertOk();
        $this->getJson("/api/enfants/{$otherChild->id}")->assertNotFound();
        $this->getJson('/api/vaccinations')->assertForbidden();
        $this->getJson("/api/vaccinations/{$vaccination->id}")->assertNotFound();
        $this->getJson("/api/vaccinations/enfant/{$ownChild->id}")->assertForbidden();
        $this->putJson("/api/enfants/{$ownChild->id}", ['nom' => 'Tentative'])->assertForbidden();
        $this->deleteJson("/api/enfants/{$ownChild->id}")->assertForbidden();
    }

    public function test_badiene_gox_cannot_read_child_or_vaccination_records_without_a_rule(): void
    {
        $midwife = $this->createMidwife();
        $badiene = $this->createBadiene($midwife);
        $patient = $this->createPatient($midwife, $badiene);
        $child = $this->createChild($this->createDelivery($patient, $midwife));

        $this->actingAs($badiene->user, 'api');

        $this->getJson('/api/enfants')->assertForbidden();
        $this->getJson("/api/enfants/{$child->id}")->assertNotFound();
        $this->getJson('/api/vaccinations')->assertForbidden();
    }

    public function test_midwife_can_create_records_in_scope_but_cannot_reassign_or_delete_them(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $delivery = $this->createDelivery($this->createPatient($midwife), $midwife);
        $otherDelivery = $this->createDelivery($this->createPatient($otherMidwife), $otherMidwife);
        $child = $this->createChild($delivery);
        $otherChild = $this->createChild($otherDelivery);
        $vaccination = $this->createVaccination($child);

        $this->actingAs($midwife->user, 'api');

        $this->postJson('/api/enfants', [
            'nom' => 'Enfant',
            'prenom' => 'Synthétique',
            'lieu_naissance' => 'Structure fictive',
            'sexe' => 'F',
            'accouchement_id' => $delivery->id,
            'date_naissance' => '1900-01-01',
        ])->assertCreated()
            ->assertJsonPath('date_naissance', $delivery->date);

        $this->postJson('/api/enfants', [
            'nom' => 'Enfant',
            'prenom' => 'Hors portée',
            'lieu_naissance' => 'Structure fictive',
            'sexe' => 'M',
            'accouchement_id' => $otherDelivery->id,
        ])->assertNotFound();

        $this->postJson('/api/vaccinations', [
            'enfant_id' => $child->id,
            'nom' => 'Vaccin de test',
            'dose' => '1',
            'date' => '2026-12-01',
        ])->assertCreated();

        $this->postJson('/api/vaccinations', [
            'enfant_id' => $otherChild->id,
            'nom' => 'Vaccin de test',
            'dose' => '1',
            'date' => '2026-12-01',
        ])->assertNotFound();

        $this->putJson("/api/enfants/{$child->id}", [
            'prenom' => 'Prénom corrigé',
            'date_naissance' => '1900-01-01',
            'sexe' => 'M',
            'accouchement_id' => $otherDelivery->id,
        ])->assertOk();
        $this->assertSame('Prénom corrigé', $child->fresh()->prenom);
        $this->assertSame($delivery->date, $child->fresh()->date_naissance);
        $this->assertSame('F', $child->fresh()->sexe);
        $this->assertSame($delivery->id, $child->fresh()->accouchement_id);

        $this->putJson("/api/vaccinations/{$vaccination->id}", [
            'nom' => 'Vaccin modifié',
            'enfant_id' => $otherChild->id,
        ])->assertOk();
        $this->assertSame('Vaccin modifié', $vaccination->fresh()->nom);
        $this->assertSame($child->id, $vaccination->fresh()->enfant_id);

        $this->deleteJson("/api/enfants/{$child->id}")->assertForbidden();
        $this->deleteJson("/api/vaccinations/{$vaccination->id}")->assertForbidden();
        $this->assertDatabaseHas('enfants', ['id' => $child->id]);
        $this->assertDatabaseHas('vaccinations', ['id' => $vaccination->id]);
    }

    public function test_admin_has_read_only_access_until_child_health_write_permissions_are_defined(): void
    {
        $admin = $this->createUser('admin');
        $midwife = $this->createMidwife();
        $child = $this->createChild($this->createDelivery($this->createPatient($midwife), $midwife));
        $vaccination = $this->createVaccination($child);

        $this->actingAs($admin, 'api');

        $this->getJson('/api/enfants')->assertOk()->assertJsonCount(1, 'Liste_des_enfants');
        $this->getJson('/api/vaccinations')->assertOk()->assertJsonCount(1, 'Liste des vaccinations');
        $this->putJson("/api/enfants/{$child->id}", ['nom' => 'Admin'])->assertForbidden();
        $this->putJson("/api/vaccinations/{$vaccination->id}", ['nom' => 'Admin'])->assertForbidden();
        $this->deleteJson("/api/enfants/{$child->id}")->assertForbidden();
        $this->deleteJson("/api/vaccinations/{$vaccination->id}")->assertForbidden();
    }

    private function createUser(string $role): User
    {
        $this->sequence++;
        $user = User::query()->create([
            'prenom' => "Test{$this->sequence}",
            'nom' => "User{$this->sequence}",
            'adresse' => 'Adresse fictive',
            'telephone' => 700000000 + $this->sequence,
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
            'matricule' => "TEST-{$user->id}",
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

    private function createPatient(SageFemme $midwife, ?BadienGox $badiene = null): Patiente
    {
        return Patiente::query()->create([
            'lieu_de_naissance' => 'Lieu fictif',
            'user_id' => $this->createUser('patiente')->id,
            'sage_femme_id' => $midwife->id,
            'badien_gox_id' => $badiene?->id,
            'date_de_naissance' => '1990-01-01',
            'profession' => 'Profession fictive',
        ]);
    }

    private function createDelivery(Patiente $patient, SageFemme $midwife): Accouchement
    {
        $pregnancy = Grossesse::query()->create([
            'patiente_id' => $patient->id,
            'date_debut' => '2026-01-01',
            'date_prevue_accouchement' => '2026-10-08',
        ]);

        return Accouchement::query()->create([
            'grossesse_id' => $pregnancy->id,
            'sage_femme_id' => $midwife->id,
            'lieu' => 'maternité',
            'mode' => 'naturel',
            'date' => '2026-10-08',
            'heure' => '08:30:00',
            'terme' => 'à terme',
            'mois_grossesse' => 9,
            'debut_travail' => '04:00:00',
            'perinee' => 'intact',
            'evolution_reanimation' => 'favorable',
        ]);
    }

    private function createChild(Accouchement $delivery): Enfant
    {
        return Enfant::query()->create([
            'nom' => 'Enfant',
            'prenom' => "Enfant {$delivery->id}",
            'lieu_naissance' => 'Structure fictive',
            'date_naissance' => $delivery->date,
            'sexe' => 'F',
            'accouchement_id' => $delivery->id,
        ]);
    }

    private function createVaccination(Enfant $child): Vaccination
    {
        return Vaccination::query()->create([
            'enfant_id' => $child->id,
            'date' => '2026-11-20',
            'date_vaccination' => null,
            'nom' => 'Vaccin synthétique',
            'observation' => null,
            'dose' => '1',
        ]);
    }
}
