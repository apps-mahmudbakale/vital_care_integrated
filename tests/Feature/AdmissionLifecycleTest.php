<?php

namespace Tests\Feature;

use App\Livewire\Admissions\NursingTasks;
use App\Models\Admission;
use App\Models\AdmissionTransfer;
use App\Models\Bed;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\NursingNote;
use App\Models\NursingTask;
use App\Models\Patient;
use App\Models\ProgressReport;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdmissionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Branch $branch;
    private Ward $ward;
    private Ward $icu;
    private Bed $bed;
    private Bed $icuBed;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch->id);

        $this->ward = Ward::create(['name' => 'General Ward']);
        $this->icu = Ward::create(['name' => 'ICU']);
        $this->bed = Bed::create(['ward_id' => $this->ward->id, 'name' => 'G-01', 'price' => 5000, 'status' => 'available']);
        $this->icuBed = Bed::create(['ward_id' => $this->icu->id, 'name' => 'I-01', 'price' => 15000, 'status' => 'available']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function admit(array $attrs = []): Admission
    {
        $admission = Admission::create(array_merge([
            'patient_id' => $this->patient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ], $attrs));

        $this->bed->fresh()->update(['status' => 'occupied']);

        return $admission;
    }

    private function act(?User $user = null)
    {
        return $this->actingAs($user ?? $this->user)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_index_renders_every_tab(): void
    {
        $this->admit();

        $this->act()->get(route('app.admissions.index'))->assertOk()->assertSee('Active Admissions');
        $this->act()->get(route('app.admissions.index', ['tab' => 'requests']))->assertOk()->assertSee('inbound-patient-filter');
        $this->act()->get(route('app.admissions.index', ['tab' => 'beds']))->assertOk()->assertSee('Available only');
        $this->act()->get(route('app.admissions.index', ['status' => 'discharged']))->assertOk();
    }

    public function test_requests_tab_lists_admissions_without_a_bed(): void
    {
        $this->admit(['bed_id' => null, 'ward_id' => null, 'reason' => 'Chest pain']);

        $this->act()->get(route('app.admissions.index', ['tab' => 'requests']))
            ->assertOk()
            ->assertSee('Chest pain')
            ->assertSee('Unassigned')
            ->assertSee('tabler-dots-vertical');
    }

    public function test_beds_tab_filters_by_patient_and_ward(): void
    {
        $icuPatient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        $this->admit();

        Admission::create([
            'patient_id' => $icuPatient->id,
            'ward_id' => $this->icu->id,
            'bed_id' => $this->icuBed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);
        $this->icuBed->fresh()->update(['status' => 'occupied']);

        $this->act()
            ->get(route('app.admissions.tabs.load', [
                'tab' => 'beds',
                'patient_id' => $this->patient->id,
            ]))
            ->assertOk()
            ->assertSee('beds-patient-filter')
            ->assertSee('G-01')
            ->assertDontSee('I-01');

        $this->act()
            ->get(route('app.admissions.tabs.load', [
                'tab' => 'beds',
                'ward_id' => $this->icu->id,
            ]))
            ->assertOk()
            ->assertSee('beds-ward-filter')
            ->assertSee('I-01')
            ->assertDontSee('G-01');
    }

    public function test_bed_status_shows_occupied_and_free_tiles(): void
    {
        $this->admit();

        $this->act()->get(route('app.admissions.index', ['tab' => 'beds']))
            ->assertOk()
            ->assertSee('Occupied')
            ->assertSee('Free')
            ->assertSee('G-01')
            ->assertSee('I-01')
            ->assertSee($this->patient->user->FullName());
    }

    public function test_discharged_tab_filters_by_discharge_date_range(): void
    {
        $oldPatient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $recentPatient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        Admission::create([
            'patient_id' => $oldPatient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_DISCHARGED,
            'admitted_at' => now()->subDays(12),
            'discharged_at' => now()->subDays(10),
            'branch_id' => $this->branch->id,
        ]);
        Admission::create([
            'patient_id' => $recentPatient->id,
            'ward_id' => $this->icu->id,
            'bed_id' => $this->icuBed->id,
            'status' => Admission::STATUS_DISCHARGED,
            'admitted_at' => now()->subDay(),
            'discharged_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()
            ->get(route('app.admissions.tabs.load', [
                'tab' => 'discharged',
                'discharged_from' => now()->subDay()->toDateString(),
                'discharged_to' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('admission-date-range')
            ->assertSee('tabler-dots-vertical')
            ->assertSee('I-01')
            ->assertDontSee('G-01');

        $this->act()
            ->get(route('app.admissions.tabs.load', [
                'tab' => 'discharged',
                'discharged_from' => now()->subDays(15)->toDateString(),
                'discharged_to' => now()->subDays(5)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('G-01')
            ->assertDontSee('I-01');
    }

    public function test_active_and_discharged_tabs_filter_by_patient_and_ward(): void
    {
        $activePatient = Patient::factory()->create([
            'branch_id' => $this->branch->id,
            'hospital_no' => 'HN-ACTIVE-1',
        ]);
        $otherActivePatient = Patient::factory()->create([
            'branch_id' => $this->branch->id,
            'hospital_no' => 'HN-ACTIVE-2',
        ]);

        Admission::create([
            'patient_id' => $activePatient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);
        Admission::create([
            'patient_id' => $otherActivePatient->id,
            'ward_id' => $this->icu->id,
            'bed_id' => $this->icuBed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'active', 'patient_id' => $activePatient->id]))
            ->assertOk()
            ->assertSee('tabler-dots-vertical')
            ->assertSee('G-01')
            ->assertDontSee('I-01');

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'active', 'ward_id' => $this->icu->id]))
            ->assertOk()
            ->assertSee('I-01')
            ->assertDontSee('G-01');

        $dischargedPatient = Patient::factory()->create([
            'branch_id' => $this->branch->id,
            'hospital_no' => 'HN-DISCHARGED-1',
        ]);
        $otherDischargedPatient = Patient::factory()->create([
            'branch_id' => $this->branch->id,
            'hospital_no' => 'HN-DISCHARGED-2',
        ]);

        Admission::create([
            'patient_id' => $dischargedPatient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_DISCHARGED,
            'admitted_at' => now()->subDay(),
            'discharged_at' => now(),
            'branch_id' => $this->branch->id,
        ]);
        Admission::create([
            'patient_id' => $otherDischargedPatient->id,
            'ward_id' => $this->icu->id,
            'bed_id' => $this->icuBed->id,
            'status' => Admission::STATUS_DISCHARGED,
            'admitted_at' => now()->subDay(),
            'discharged_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'discharged', 'patient_id' => $dischargedPatient->id]))
            ->assertOk()
            ->assertSee('G-01')
            ->assertDontSee('I-01');

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'discharged', 'ward_id' => $this->icu->id]))
            ->assertOk()
            ->assertSee('I-01')
            ->assertDontSee('G-01');
    }

    public function test_inbound_tab_filters_by_patient_and_ward(): void
    {
        Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => null,
            'reason' => 'First inbound reason',
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $otherPatient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        Admission::create([
            'patient_id' => $otherPatient->id,
            'ward_id' => $this->icu->id,
            'bed_id' => null,
            'reason' => 'Second inbound reason',
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'inbound', 'patient_id' => $otherPatient->id]))
            ->assertOk()
            ->assertSee('Second inbound reason')
            ->assertDontSee('First inbound reason');

        $this->act()
            ->get(route('app.admissions.tabs.load', ['tab' => 'inbound', 'ward_id' => $this->ward->id]))
            ->assertOk()
            ->assertSee('First inbound reason')
            ->assertDontSee('Second inbound reason');
    }

    public function test_store_allows_an_inbound_admission_without_a_bed(): void
    {
        $response = $this->act()->post(route('app.admissions.store'), [
            'patient_id' => $this->patient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => '',
            'reason' => 'Awaiting bed',
        ]);

        $admission = Admission::firstOrFail();

        $response->assertRedirect(route('app.admissions.show', $admission));
        $this->assertNull($admission->bed_id);
        $this->assertSame($this->ward->id, $admission->ward_id);
        $this->assertSame(Admission::STATUS_ADMITTED, $admission->status);
        $this->assertSame('available', $this->bed->fresh()->status);
        $this->assertSame(0, Billing::where('admission_id', $admission->id)->count());
    }

    public function test_beds_endpoint_returns_only_free_beds_for_a_ward(): void
    {
        $this->admit();

        $response = $this->act()->getJson(route('app.admissions.beds', ['ward_id' => $this->icu->id]));

        $response->assertOk();
        $ids = collect($response->json())->pluck('id')->all();
        $this->assertContains($this->icuBed->id, $ids);
        $this->assertNotContains($this->bed->id, $ids);
    }

    public function test_assigning_a_bed_logs_a_transfer_and_frees_the_old_bed(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.assign-bed', $admission), [
            'ward_id' => $this->icu->id,
            'bed_id' => $this->icuBed->id,
            'reason' => 'Needs monitoring',
        ])->assertOk();

        $admission->refresh();
        $this->assertSame($this->icu->id, $admission->ward_id);
        $this->assertSame($this->icuBed->id, $admission->bed_id);
        $this->assertSame('available', $this->bed->fresh()->status);
        $this->assertSame('occupied', $this->icuBed->fresh()->status);

        $transfer = AdmissionTransfer::first();
        $this->assertNotNull($transfer);
        $this->assertSame($this->bed->id, $transfer->from_bed_id);
        $this->assertSame($this->icuBed->id, $transfer->to_bed_id);
        $this->assertSame('Needs monitoring', $transfer->reason);
    }

    public function test_assigning_an_occupied_bed_is_rejected(): void
    {
        $first = $this->admit();
        $other = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $second = Admission::create([
            'patient_id' => $other->id,
            'ward_id' => $this->icu->id,
            'bed_id' => null,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now(),
            'branch_id' => $this->branch->id,
        ]);

        $this->act()->postJson(route('app.admissions.assign-bed', $second), [
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
        ])->assertStatus(422)->assertJsonValidationErrors('bed_id');

        $this->assertSame($this->bed->id, $first->fresh()->bed_id);
        $this->assertNull($second->fresh()->bed_id);
    }

    public function test_assigning_a_bed_from_another_ward_is_rejected(): void
    {
        $admission = $this->admit(['bed_id' => null, 'ward_id' => null]);

        $this->act()->postJson(route('app.admissions.assign-bed', $admission), [
            'ward_id' => $this->icu->id,
            'bed_id' => $this->bed->id,
        ])->assertStatus(422)->assertJsonValidationErrors('bed_id');
    }

    public function test_assignment_modal_renders(): void
    {
        $admission = $this->admit();

        $this->act()->get(route('app.admissions.assign-bed.form', $admission))
            ->assertOk()
            ->assertSee('Assign Bed');
    }

    public function test_discharge_records_outcome_and_frees_the_bed(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered',
            'settlement' => 'bill',
        ])->assertOk();

        $admission->refresh();
        $this->assertSame(Admission::STATUS_DISCHARGED, $admission->status);
        $this->assertSame('recovered', $admission->outcome);
        $this->assertSame($this->user->id, $admission->discharged_by);
        $this->assertSame('available', $this->bed->fresh()->status);
    }

    public function test_discharge_as_died_requires_a_cause(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'died',
            'settlement' => 'bill',
        ])->assertStatus(422)->assertJsonValidationErrors('cause_of_death');

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'died',
            'cause_of_death' => 'Cardiac arrest',
            'settlement' => 'bill',
        ])->assertOk();

        $this->assertSame('Cardiac arrest', $admission->fresh()->cause_of_death);
    }

    public function test_discharging_twice_is_rejected(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered', 'settlement' => 'bill',
        ])->assertOk();

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered', 'settlement' => 'bill',
        ])->assertStatus(422);
    }

    public function test_waiving_is_admin_only_and_voids_outstanding_bills(): void
    {
        $admission = $this->admit();
        $bill = Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'branch_id' => $this->branch->id,
            'admission_id' => $admission->id,
            'gross_amount' => 5000,
            'payable_amount' => 5000,
            'amount' => 5000,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act()->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered',
            'settlement' => 'waive',
            'settlement_waiver_reason' => 'Hardship',
        ])->assertForbidden();

        $this->assertSame(Admission::STATUS_ADMITTED, $admission->fresh()->status);

        $admin = User::factory()->create();
        $admin->branches()->attach($this->branch->id);
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole('admin');

        $this->act($admin)->postJson(route('app.admissions.discharge', $admission), [
            'outcome' => 'recovered',
            'settlement' => 'waive',
            'settlement_waiver_reason' => 'Hardship',
        ])->assertOk();

        $this->assertSame('Hardship', $admission->fresh()->settlement_waiver_reason);
        $this->assertSame(Billing::STATUS_VOID, $bill->fresh()->status);
        $this->assertSame(5000.0, (float) $bill->fresh()->written_off_amount);
    }

    public function test_critical_flag_toggles(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.critical', $admission))->assertOk();
        $this->assertTrue($admission->fresh()->is_critical);

        $this->act()->postJson(route('app.admissions.critical', $admission))->assertOk();
        $this->assertFalse($admission->fresh()->is_critical);
    }

    public function test_history_modal_lists_all_stays(): void
    {
        $old = $this->admit([
            'status' => Admission::STATUS_DISCHARGED,
            'admitted_at' => now()->subMonths(3),
            'discharged_at' => now()->subMonths(3)->addDays(4),
            'outcome' => 'referred',
            'bed_id' => null,
        ]);
        $current = $this->admit();

        $response = $this->act()->get(route('app.admissions.history', $current));

        $response->assertOk()->assertSee('Admission History')->assertSee('Referred');
        $this->assertSame(2, $response->viewData('rows')->count());
    }

    public function test_nursing_task_can_be_added_without_a_due_date(): void
    {
        $admission = $this->admit();

        Livewire::test(NursingTasks::class, ['admission' => $admission])
            ->set('task_description', 'Administer Paracetamol')
            ->set('due_at', '')
            ->call('addTask')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nursing_tasks', [
            'admission_id' => $admission->id,
            'task_description' => 'Administer Paracetamol',
            'due_at' => null,
        ]);
    }

    public function test_nursing_task_modal_posts_to_the_multi_task_store_route(): void
    {
        $admission = $this->admit();

        $this->act()->get(route('app.admissions.nursing-task.form', $admission))
            ->assertOk()
            ->assertSee(route('app.admissions.nursing-tasks.store', $admission), false)
            ->assertSee('name="tasks[0][task_description]"', false)
            ->assertSee('id="add-nursing-task-row"', false)
            ->assertSee('Add Nursing Tasks');
    }

    public function test_multiple_nursing_tasks_can_be_saved_in_one_post(): void
    {
        $admission = $this->admit();

        $this->act()->post(route('app.admissions.nursing-tasks.store', $admission), [
            'tasks' => [
                ['task_description' => 'Administer Paracetamol', 'due_at' => ''],
                ['task_description' => 'Check blood pressure', 'due_at' => '2026-12-01T09:30'],
                ['task_description' => '   ', 'due_at' => ''],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('notify.message', '2 nursing tasks added successfully.');

        $this->assertDatabaseHas('nursing_tasks', [
            'admission_id' => $admission->id,
            'task_description' => 'Administer Paracetamol',
            'due_at' => null,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('nursing_tasks', [
            'admission_id' => $admission->id,
            'task_description' => 'Check blood pressure',
            'due_at' => '2026-12-01 09:30:00',
            'status' => 'pending',
        ]);
        $this->assertSame(2, NursingTask::where('admission_id', $admission->id)->count());
    }

    public function test_nursing_task_store_requires_at_least_one_description(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.nursing-tasks.store', $admission), [
            'tasks' => [
                ['task_description' => '', 'due_at' => ''],
                ['task_description' => '   ', 'due_at' => ''],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tasks.0.task_description');

        $this->assertSame(0, NursingTask::where('admission_id', $admission->id)->count());
    }

    public function test_nursing_note_modal_uses_summernote_and_multi_store_route(): void
    {
        $admission = $this->admit();

        $this->act()->get(route('app.admissions.nursing-note.form', $admission))
            ->assertOk()
            ->assertSee(route('app.admissions.nursing-notes.store', $admission), false)
            ->assertSee('name="notes[0][note]"', false)
            ->assertSee('js-note-editor')
            ->assertSee('id="add-nursing-note-row"', false)
            ->assertSee('Add Nursing Notes');
    }

    public function test_multiple_nursing_notes_can_be_saved_in_one_post(): void
    {
        $admission = $this->admit();

        $this->act()->post(route('app.admissions.nursing-notes.store', $admission), [
            'notes' => [
                ['note' => '<p>First observation</p>'],
                ['note' => '<p><br></p>'],
                ['note' => '<p>Second <strong>observation</strong></p><script>alert(1)</script>'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('notify.message', '2 nursing notes added successfully.');

        $this->assertDatabaseHas('nursing_notes', [
            'admission_id' => $admission->id,
            'user_id' => $this->user->id,
            'note' => '<p>First observation</p>',
        ]);
        $this->assertDatabaseHas('nursing_notes', [
            'admission_id' => $admission->id,
            'user_id' => $this->user->id,
            'note' => '<p>Second <strong>observation</strong></p>',
        ]);
        $this->assertSame(2, NursingNote::where('admission_id', $admission->id)->count());
    }

    public function test_nursing_note_store_rejects_empty_editors(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.nursing-notes.store', $admission), [
            'notes' => [
                ['note' => '<p><br></p>'],
                ['note' => '   '],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('notes.0.note');

        $this->assertSame(0, NursingNote::where('admission_id', $admission->id)->count());
    }

    public function test_progress_report_modal_uses_summernote_and_multi_store_route(): void
    {
        $admission = $this->admit();

        $this->act()->get(route('app.admissions.progress-report.form', $admission))
            ->assertOk()
            ->assertSee(route('app.admissions.progress-reports.store', $admission), false)
            ->assertSee('name="reports[0][report]"', false)
            ->assertSee('js-report-editor')
            ->assertSee('id="add-progress-report-row"', false)
            ->assertSee('Add Progress Reports');
    }

    public function test_multiple_progress_reports_can_be_saved_in_one_post(): void
    {
        $admission = $this->admit();

        $this->act()->post(route('app.admissions.progress-reports.store', $admission), [
            'reports' => [
                ['report' => '<p>Patient is improving.</p>'],
                ['report' => '<p><br></p>'],
                ['report' => '<p>Continuing <em>physiotherapy</em>.</p>'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success')
            ->assertJsonPath('notify.message', '2 progress reports saved successfully.');

        $this->assertDatabaseHas('progress_reports', [
            'admission_id' => $admission->id,
            'user_id' => $this->user->id,
            'report' => '<p>Patient is improving.</p>',
        ]);
        $this->assertDatabaseHas('progress_reports', [
            'admission_id' => $admission->id,
            'user_id' => $this->user->id,
            'report' => '<p>Continuing <em>physiotherapy</em>.</p>',
        ]);
        $this->assertSame(2, ProgressReport::where('admission_id', $admission->id)->count());
    }

    public function test_progress_report_store_rejects_empty_editors(): void
    {
        $admission = $this->admit();

        $this->act()->postJson(route('app.admissions.progress-reports.store', $admission), [
            'reports' => [
                ['report' => '<p><br></p>'],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reports.0.report');

        $this->assertSame(0, ProgressReport::where('admission_id', $admission->id)->count());
    }

    public function test_profile_shows_discharge_and_history_actions(): void
    {
        $admission = $this->admit();

        $this->act()->get(route('app.admissions.show', $admission))
            ->assertOk()
            ->assertSee('Discharge')
            ->assertSee('Admission History')
            ->assertSee($admission->admission_no);
    }
}
