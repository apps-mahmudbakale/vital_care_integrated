<?php

namespace Tests\Feature;

use App\Livewire\VitalForm;
use App\Models\Appointment;
use App\Models\AppointmentType;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\CheckIn;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Specialty;
use App\Models\User;
use App\Models\VitalReading;
use App\Models\VitalReference;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class QueueConsultationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;
    private Patient $patient;
    private Appointment $appointment;
    private CheckIn $checkIn;
    private Specialty $specialty;
    private Billing $bill;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('view-queue', 'web');
        Permission::findOrCreate('manage-queue', 'web');

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
        $this->staff->givePermissionTo(['view-queue', 'manage-queue']);
        session(['active_branch_id' => $this->branch->id]);

        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $type = AppointmentType::create(['name' => 'Consultation', 'duration' => 30]);
        $clinic = Clinic::create(['name' => 'General Clinic']);
        $this->specialty = Specialty::create(['name' => 'Internal Medicine']);

        $this->appointment = Appointment::create([
            'patient_id'          => $this->patient->id,
            'appointment_type_id' => $type->id,
            'clinic_id'           => $clinic->id,
            'specialty_id'        => $this->specialty->id,
            'start_at'            => now(),
            'end_at'              => now()->addHour(),
            'status'              => 'Checked-in',
            'branch_id'           => $this->branch->id,
        ]);

        $this->checkIn = CheckIn::create([
            'patient_id'     => $this->patient->id,
            'appointment_id' => $this->appointment->id,
            'specialty_id'   => $this->specialty->id,
            'clinic_id'      => $clinic->id,
            'check_in_date'  => now(),
            'branch_id'      => $this->branch->id,
        ]);

        app(QueueService::class)->queueVisitForCheckIn($this->checkIn, $this->staff);

        $this->bill = Billing::create([
            'service'        => 'consultation:' . $this->specialty->name,
            'service_id'     => $this->specialty->id,
            'user_id'        => $this->patient->user_id,
            'payer_id'       => $this->patient->id,
            'quantity'       => 1,
            'amount'         => 5000,
            'gross_amount'   => 5000,
            'payable_amount' => 5000,
            'bill_ref'       => 'CONSULT-' . $this->appointment->id . '-1234567890',
            'status'         => Billing::STATUS_UNPAID,
            'branch_id'      => $this->branch->id,
        ]);
    }

    private function act()
    {
        return $this->actingAs($this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_check_in_creates_vitals_and_consultation_lines(): void
    {
        $this->assertDatabaseHas('queue_entries', [
            'check_in_id'  => $this->checkIn->id,
            'service_type' => 'nursing',
            'status'       => 'waiting',
        ]);

        $this->assertDatabaseHas('queue_entries', [
            'check_in_id'  => $this->checkIn->id,
            'service_type' => 'consultation',
            'status'       => 'on_hold',
            'hold_reason'  => 'Awaiting vitals',
        ]);
    }

    public function test_waiting_list_shows_vitals_and_consultation_labels_with_specialty(): void
    {
        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Vitals')
            ->assertSee('Triage / vital signs')
            ->assertSee('Consultation')
            ->assertSee('Internal Medicine')
            ->assertSee('Payment pending')
            ->assertDontSee('Open consultation chart');
    }

    public function test_paid_consultation_line_gets_a_chart_action(): void
    {
        $this->bill->update(['status' => Billing::STATUS_PAID]);

        $url = route('app.checkins.complaint', $this->checkIn);

        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Payment confirmed')
            ->assertSee('tabler-dots-vertical')
            ->assertSee('data-bs-target="#global-modal"', false)
            ->assertSee('data-url="' . $url . '"', false)
            ->assertDontSee('href="' . $url . '"', false);

        $nursing = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'nursing')
            ->firstOrFail();

        $this->assertSame('Vitals', $nursing->service_label);
        $this->assertSame('Internal Medicine', $nursing->specialty_name);
    }

    public function test_unpaid_consultation_line_has_no_chart_link(): void
    {
        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Payment pending')
            ->assertDontSee('Open consultation chart');
    }

    public function test_recording_vitals_completes_triage_and_releases_consultation(): void
    {
        $reference = VitalReference::create([
            'name'      => 'Pulse',
            'min_value' => 60,
            'max_value' => 100,
            'unit'      => 'bpm',
        ]);

        $this->act();

        Livewire::test(VitalForm::class, ['patient' => $this->patient])
            ->set('readings.0.vital_reference_id', $reference->id)
            ->set('readings.0.value', '72')
            ->call('save')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('vital_readings', [
            'patient_id'         => $this->patient->id,
            'check_in_id'        => $this->checkIn->id,
            'vital_reference_id' => $reference->id,
            'value'              => '72',
        ]);

        $nursing = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'nursing')
            ->firstOrFail();
        $consultation = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'consultation')
            ->firstOrFail();

        $this->assertSame('completed', $nursing->status);
        $this->assertSame('waiting', $consultation->status);
        $this->assertNull($consultation->hold_reason);

        $this->get(route('app.waiting-list'))
            ->assertOk()
            ->assertSee('Consultation');
    }

    public function test_queue_actions_are_contextual_vitals_or_chart(): void
    {
        $this->bill->update(['status' => Billing::STATUS_PAID]);

        $nursing = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'nursing')
            ->firstOrFail();
        $consultation = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'consultation')
            ->firstOrFail();

        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Take Vitals')
            ->assertSee('data-url="' . route('app.vitals.create', $this->patient->id) . '"', false)
            ->assertSee('data-bs-target="#global-modal"', false)
            ->assertSee('data-url="' . route('app.checkins.complaint', $this->checkIn) . '"', false)
            ->assertDontSee('href="' . route('app.checkins.complaint', $this->checkIn) . '"', false)
            ->assertDontSee('queue-attend')
            ->assertDontSee(route('app.app.queue.call', $nursing->id))
            ->assertDontSee(route('app.app.queue.call', $consultation->id));
    }

    public function test_queue_only_fetches_todays_entries(): void
    {
        $today = QueueEntry::where('check_in_id', $this->checkIn->id)
            ->where('service_type', 'nursing')
            ->firstOrFail();

        $stale = QueueEntry::create([
            'patient_id'       => $this->patient->id,
            'appointment_id'   => $this->appointment->id,
            'check_in_id'      => $this->checkIn->id,
            'service_type'     => 'nursing',
            'queue_number'     => 'STALE-1',
            'status'           => 'waiting',
            'priority'         => 'normal',
            'check_in_time'    => now()->subDay(),
            'queue_entry_time' => now()->subDay(),
            'branch_id'        => $this->branch->id,
        ]);

        $entries = app(QueueService::class)->getQueueEntries('all', 'all');

        $this->assertTrue($entries->contains(fn (QueueEntry $entry) => $entry->id === $today->id));
        $this->assertFalse($entries->contains(fn (QueueEntry $entry) => $entry->id === $stale->id));

        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee($today->queue_number)
            ->assertDontSee($stale->queue_number);
    }

    public function test_waiting_list_actions_are_compact_and_in_ellipsis(): void
    {
        $this->act()->get(route('app.waiting-list', ['status' => 'all']))
            ->assertOk()
            ->assertSee('queue-table')
            ->assertSee('table-sm')
            ->assertSee('tabler-dots-vertical')
            ->assertDontSee('btn-group btn-group-sm');
    }
}
