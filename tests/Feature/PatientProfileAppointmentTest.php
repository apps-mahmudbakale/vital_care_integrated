<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientProfileAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function act()
    {
        return $this->actingAs($this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_profile_schedule_appointment_link_opens_the_global_modal(): void
    {
        $this->act()->get(route('app.patients.show', $this->patient))
            ->assertOk()
            ->assertSee('Schedule Appointment')
            ->assertSee('data-bs-target="#global-modal"', false)
            ->assertSee('data-url="' . route('app.appointments.create.patient', $this->patient) . '"', false);
    }

    public function test_patient_specific_appointment_form_preselects_the_patient(): void
    {
        $this->act()->get(route('app.appointments.create.patient', $this->patient))
            ->assertOk()
            ->assertSee('value="' . $this->patient->id . '" selected', false);
    }

    public function test_standard_appointment_create_route_still_works(): void
    {
        $this->act()->get(route('app.appointments.create'))->assertOk();
    }
}
