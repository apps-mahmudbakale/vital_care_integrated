<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentSaveTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'patient_id'          => $this->patient->id,
            'appointment_type_id' => $this->type->id,
            'clinic_id'           => $this->clinic->id,
            'specialty_id'        => $this->specialty->id,
            'start_at'            => now()->addDay()->format('Y-m-d\TH:i'),
            'end_at'              => now()->addDay()->addHour()->format('Y-m-d\TH:i'),
        ];
    }

    private Branch $branch;
    private User $user;
    private Patient $patient;
    private AppointmentType $type;
    private Clinic $clinic;
    private Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch->id);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $this->type = AppointmentType::create(['name' => 'Consultation', 'duration' => 30]);
        $this->clinic = Clinic::create(['name' => 'Main Clinic']);
        $this->specialty = Specialty::create(['name' => 'General Medicine']);
    }

    private function act()
    {
        return $this->actingAs($this->user)
            ->withSession(['active_branch_id' => $this->branch->id])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest']);
    }

    public function test_appointment_can_be_saved_via_ajax(): void
    {
        $this->act()->postJson(route('app.appointments.store'), $this->payload())
            ->assertOk()
            ->assertJsonPath('message', 'Appointment scheduled successfully.')
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('notify.message', 'Appointment scheduled successfully.')
            ->assertJsonPath('patient_name', $this->patient->user->firstname);

        $this->assertDatabaseHas('appointments', [
            'patient_id'          => $this->patient->id,
            'appointment_type_id' => $this->type->id,
            'clinic_id'           => $this->clinic->id,
            'specialty_id'        => $this->specialty->id,
            'created_by'          => $this->user->id,
            'branch_id'           => $this->branch->id,
            'status'              => 'Scheduled',
        ]);
        $this->assertSame(1, Appointment::count());
    }

    public function test_appointment_form_uses_the_global_modal_handler(): void
    {
        $this->act()->get(route('app.appointments.create.patient', $this->patient))
            ->assertOk()
            ->assertSee('data-modal-form', false)
            ->assertSee('data-refresh="appointment-form"', false)
            ->assertDontSee("$.post(url, data", false);
    }

    public function test_appointment_update_returns_a_notification_payload(): void
    {
        $appointment = Appointment::create($this->payload() + [
            'created_by' => $this->user->id,
            'branch_id'  => $this->branch->id,
            'status'     => 'Scheduled',
        ]);

        $this->act()->putJson(route('app.appointments.update', $appointment), $this->payload())
            ->assertOk()
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('notify.message', 'Appointment updated successfully.');
    }
}
