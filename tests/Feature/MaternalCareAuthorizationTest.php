<?php

namespace Tests\Feature;

use App\Models\Accouchement;
use App\Models\BadienGox;
use App\Models\Conseil;
use App\Models\Consultaton;
use App\Models\DistrictSanitaire;
use App\Models\Grossesse;
use App\Models\Patiente;
use App\Models\RegionMedical;
use App\Models\RendezVous;
use App\Models\SageFemme;
use App\Models\StructureSante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MaternalCareAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_delivery_consultation_and_visit_routes_require_authentication(): void
    {
        $this->getJson('/api/accouchements')->assertUnauthorized();
        $this->getJson('/api/accouchements/1')->assertUnauthorized();
        $this->getJson('/api/accouchements/patiente/1')->assertUnauthorized();
        $this->postJson('/api/accouchements', [])->assertUnauthorized();
        $this->putJson('/api/accouchements/1', [])->assertUnauthorized();
        $this->deleteJson('/api/accouchements/1')->assertUnauthorized();

        $this->getJson('/api/consultations')->assertUnauthorized();
        $this->getJson('/api/consultations/1')->assertUnauthorized();
        $this->getJson('/api/consultations/patient/1')->assertUnauthorized();
        $this->postJson('/api/consultations', [])->assertUnauthorized();
        $this->putJson('/api/consultations/1', [])->assertUnauthorized();
        $this->deleteJson('/api/consultations/1')->assertUnauthorized();

        $this->getJson('/api/visites')->assertUnauthorized();
        $this->getJson('/api/visites/1')->assertUnauthorized();
        $this->postJson('/api/visites', ['libelle' => 'Visite fictive'])->assertUnauthorized();
    }

    public function test_midwife_can_read_and_manage_only_assigned_delivery_records(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $ownPregnancy = $this->createPregnancy($this->createPatient($midwife));
        $otherPregnancy = $this->createPregnancy($this->createPatient($otherMidwife));
        $ownDelivery = $this->createDelivery($ownPregnancy, $midwife);
        $otherDelivery = $this->createDelivery($otherPregnancy, $otherMidwife);

        $this->actingAs($midwife->user, 'api');

        $this->getJson('/api/accouchements')
            ->assertOk()
            ->assertJsonCount(1, 'accouchements')
            ->assertJsonPath('accouchements.0.id', $ownDelivery->id);
        $this->getJson("/api/accouchements/{$ownDelivery->id}")->assertOk();
        $this->getJson("/api/accouchements/{$otherDelivery->id}")->assertNotFound();
        $this->getJson("/api/accouchements/patiente/{$ownPregnancy->patiente_id}")
            ->assertOk()
            ->assertJsonCount(1, 'accouchements');
        $this->getJson("/api/accouchements/patiente/{$otherPregnancy->patiente_id}")
            ->assertNotFound();

        $this->putJson("/api/accouchements/{$ownDelivery->id}", [
            'pathologie' => 'Observation fictive',
            'grossesse_id' => $otherPregnancy->id,
            'sage_femme_id' => $otherMidwife->id,
        ])->assertOk();
        $this->assertSame($ownPregnancy->id, $ownDelivery->fresh()->grossesse_id);
        $this->assertSame($midwife->id, $ownDelivery->fresh()->sage_femme_id);

        $this->deleteJson("/api/accouchements/{$ownDelivery->id}")->assertForbidden();
        $this->assertDatabaseHas('accouchements', ['id' => $ownDelivery->id]);
    }

    public function test_patient_can_read_own_delivery_but_cannot_mutate_it_and_badiene_is_denied(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $patient = $this->createPatient($midwife);
        $ownDelivery = $this->createDelivery($this->createPregnancy($patient), $midwife);
        $otherDelivery = $this->createDelivery(
            $this->createPregnancy($this->createPatient($otherMidwife)),
            $otherMidwife,
        );

        $this->actingAs($patient->user, 'api');
        $this->getJson("/api/accouchements/{$ownDelivery->id}")->assertOk();
        $this->getJson("/api/accouchements/{$otherDelivery->id}")->assertNotFound();
        $this->putJson("/api/accouchements/{$ownDelivery->id}", [
            'pathologie' => 'Tentative fictive',
        ])->assertForbidden();
        $this->deleteJson("/api/accouchements/{$ownDelivery->id}")->assertForbidden();

        $badiene = $this->createBadiene($midwife);
        $assignedPatient = $this->createPatient($midwife, $badiene);
        $assignedDelivery = $this->createDelivery($this->createPregnancy($assignedPatient), $midwife);
        $this->actingAs($badiene->user, 'api');
        $this->getJson('/api/accouchements')->assertForbidden();
        $this->getJson("/api/accouchements/{$assignedDelivery->id}")->assertNotFound();
    }

    public function test_consultations_are_scoped_to_attending_midwife_and_related_pregnancy(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $ownPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($otherMidwife);
        $ownAppointment = $this->createAppointment($this->createPregnancy($ownPatient));
        $otherAppointment = $this->createAppointment($this->createPregnancy($otherPatient));
        $ownConsultation = $this->createConsultation($ownAppointment, $midwife);
        $otherConsultation = $this->createConsultation($otherAppointment, $otherMidwife);

        $this->actingAs($midwife->user, 'api');

        $this->getJson('/api/consultations')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ownConsultation->id);
        $this->getJson("/api/consultations/{$ownConsultation->id}")->assertOk();
        $this->getJson("/api/consultations/{$otherConsultation->id}")->assertNotFound();
        $this->getJson("/api/consultations/patient/{$ownPatient->id}")
            ->assertOk()
            ->assertJsonCount(1, 'consultations');
        $this->getJson("/api/consultations/patient/{$otherPatient->id}")
            ->assertOk()
            ->assertJsonCount(0, 'consultations');

        $this->postJson('/api/consultations', $this->consultationPayload($ownAppointment))
            ->assertCreated();
        $this->postJson('/api/consultations', $this->consultationPayload($otherAppointment))
            ->assertNotFound();

        $this->putJson("/api/consultations/{$ownConsultation->id}", [
            'plaintes' => 'Plainte synthétique',
            'rendez_vous_id' => $otherAppointment->id,
            'sage_femme_id' => $otherMidwife->id,
        ])->assertOk();
        $this->assertSame($ownAppointment->id, $ownConsultation->fresh()->rendez_vous_id);
        $this->assertSame($midwife->id, $ownConsultation->fresh()->sage_femme_id);

        $this->deleteJson("/api/consultations/{$ownConsultation->id}")->assertForbidden();
        $this->assertDatabaseHas('consultatons', ['id' => $ownConsultation->id]);
    }

    public function test_patients_cannot_read_consultations_and_visites_fail_closed(): void
    {
        $midwife = $this->createMidwife();
        $patient = $this->createPatient($midwife);
        $appointment = $this->createAppointment($this->createPregnancy($patient));
        $consultation = $this->createConsultation($appointment, $midwife);
        Conseil::query()->create([
            'description' => 'Conseil synthétique sans protocole clinique.',
            'image' => 'conseils/synthetic.jpg',
            'grossesse_id' => $appointment->grossesse_id,
            'sage_femme_id' => $midwife->id,
        ]);

        $this->actingAs($patient->user, 'api');
        $this->getJson('/api/consultations')->assertForbidden();
        $this->getJson("/api/consultations/{$consultation->id}")->assertNotFound();
        $this->getJson("/api/consultations/patient/{$patient->id}")->assertForbidden();
        $this->getJson("/api/grossesses/{$appointment->grossesse_id}")
            ->assertOk()
            ->assertJsonMissingPath('rendez_vous.0.consultation')
            ->assertJsonMissingPath('conseils.0');

        $admin = $this->createUser('admin');
        $this->actingAs($admin, 'api');
        $this->getJson('/api/visites')->assertNotFound();
        $this->getJson('/api/visites/1')->assertNotFound();
        $this->postJson('/api/visites', ['libelle' => 'Visite fictive'])->assertNotFound();
        $this->putJson('/api/visites/1', ['libelle' => 'Visite fictive'])->assertNotFound();
        $this->deleteJson('/api/visites/1')->assertNotFound();

        config(['features.community_visits' => true]);
        $this->getJson('/api/visites')->assertForbidden();
    }

    public function test_rendez_vous_are_scoped_and_cannot_be_reassigned_or_deleted(): void
    {
        $midwife = $this->createMidwife();
        $otherMidwife = $this->createMidwife();
        $ownPatient = $this->createPatient($midwife);
        $otherPatient = $this->createPatient($otherMidwife);
        $ownPregnancy = $this->createPregnancy($ownPatient);
        $otherPregnancy = $this->createPregnancy($otherPatient);
        $ownAppointment = $this->createAppointment($ownPregnancy);
        $otherAppointment = $this->createAppointment($otherPregnancy);

        $this->actingAs($ownPatient->user, 'api');
        $this->getJson('/api/rv')->assertOk()->assertJsonCount(1, 'Liste_des_rendez-vous');
        $this->getJson("/api/rv/{$ownAppointment->id}")->assertOk();
        $this->getJson("/api/patients/{$ownPatient->id}/rendezvous")
            ->assertOk()
            ->assertJsonCount(1, 'mes_rv');
        $this->getJson("/api/patients/{$otherPatient->id}/rendezvous")->assertNotFound();
        $this->putJson("/api/rv/{$ownAppointment->id}", ['libelle' => 'Modification refusée'])
            ->assertForbidden();
        $this->deleteJson("/api/rv/{$ownAppointment->id}")->assertForbidden();

        $this->actingAs($midwife->user, 'api');
        $this->postJson('/api/rv', [
            'grossesse_id' => $ownPregnancy->id,
            'libelle' => 'Suivi fictif',
            'date_rv' => '2026-07-01',
        ])->assertCreated()
            ->assertJsonPath('rendezVous.grossesse_id', $ownPregnancy->id);
        $this->postJson('/api/rv', [
            'grossesse_id' => $otherPregnancy->id,
            'libelle' => 'Hors périmètre',
            'date_rv' => '2026-07-01',
        ])->assertNotFound();

        $this->putJson("/api/rv/{$ownAppointment->id}", [
            'date_rv' => '2026-06-01',
            'grossesse_id' => $otherPregnancy->id,
        ])->assertOk();
        $this->assertSame($ownPregnancy->id, $ownAppointment->fresh()->grossesse_id);
        $this->deleteJson("/api/rv/{$ownAppointment->id}")->assertForbidden();

        $admin = $this->createUser('admin');
        $this->actingAs($admin, 'api');
        $this->getJson('/api/rv')->assertOk()->assertJsonCount(3, 'Liste_des_rendez-vous');
        $this->putJson("/api/rv/{$ownAppointment->id}", ['libelle' => 'Admin'])->assertForbidden();
        $this->deleteJson("/api/rv/{$ownAppointment->id}")->assertForbidden();
    }

    private function createUser(string $role): User
    {
        $this->sequence++;
        $user = User::query()->create([
            'prenom' => "Test{$this->sequence}",
            'nom' => "User{$this->sequence}",
            'adresse' => 'Adresse fictive',
            'telephone' => 710000000 + $this->sequence,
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
            'matricule' => "MAT-{$user->id}",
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

    private function createPregnancy(Patiente $patient): Grossesse
    {
        return Grossesse::query()->create([
            'patiente_id' => $patient->id,
            'date_debut' => '2026-01-01',
            'date_prevue_accouchement' => '2026-10-08',
        ]);
    }

    private function createDelivery(Grossesse $pregnancy, SageFemme $midwife): Accouchement
    {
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

    private function createAppointment(Grossesse $pregnancy): RendezVous
    {
        return RendezVous::query()->create([
            'libelle' => 'Rendez-vous fictif',
            'grossesse_id' => $pregnancy->id,
            'date_rv' => '2026-05-20',
        ]);
    }

    private function createConsultation(RendezVous $appointment, SageFemme $midwife): Consultaton
    {
        return Consultaton::query()->create([
            ...$this->consultationPayload($appointment),
            'sage_femme_id' => $midwife->id,
        ]);
    }

    private function consultationPayload(RendezVous $appointment): array
    {
        return [
            'date' => '2026-05-20',
            'terme' => 'Terme fictif',
            'SA' => 20,
            'plaintes' => null,
            'mois' => 5,
            'poids' => 60.0,
            'taille' => 160.0,
            'PB' => null,
            'temperature' => 36.5,
            'TA' => 110.0,
            'pouls' => 80,
            'rendez_vous_id' => $appointment->id,
        ];
    }
}
