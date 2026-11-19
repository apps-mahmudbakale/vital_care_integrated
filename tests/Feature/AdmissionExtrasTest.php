<?php

namespace Tests\Feature;

use App\Livewire\Admissions\FluidChart;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\FluidEntry;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdmissionExtrasTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Branch $branch;
    private Ward $ward;
    private Bed $bed;
    private Patient $patient;
    private Admission $admission;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->user = User::factory()->create();
        $this->user->branches()->attach($this->branch->id);
        $this->ward = Ward::create(['name' => 'General']);
        $this->bed = Bed::create(['ward_id' => $this->ward->id, 'name' => 'G-01', 'price' => 5000, 'status' => 'occupied']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $this->admission = Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->subDays(2),
            'branch_id' => $this->branch->id,
        ]);
    }

    private function act()
    {
        return $this->actingAs($this->user)->withSession(['active_branch_id' => $this->branch->id]);
    }

    private function discharge(): void
    {
        $this->admission->update([
            'status' => Admission::STATUS_DISCHARGED,
            'discharged_at' => now(),
            'outcome' => 'recovered',
            'discharged_by' => $this->user->id,
            'bed_id' => null,
        ]);
        $this->bed->update(['status' => 'available']);
    }

    // ── Fluid chart ───────────────────────────────────────────────────────

    public function test_fluid_chart_tab_is_on_the_profile(): void
    {
        $this->act()->get(route('app.admissions.show', $this->admission))
            ->assertOk()
            ->assertSee('Fluid Chart');
    }

    public function test_recording_a_fluid_entry(): void
    {
        Livewire::actingAs($this->user)
            ->test(FluidChart::class, ['admission' => $this->admission])
            ->set('recorded_at', now()->format('Y-m-d\TH:i'))
            ->set('route', 'iv')
            ->set('intake_ml', 500)
            ->set('output_ml', 200)
            ->set('urine_ml', 200)
            ->set('notes', 'Post-op')
            ->call('addEntry')
            ->assertHasNoErrors();

        $entry = FluidEntry::first();
        $this->assertSame($this->admission->id, $entry->admission_id);
        $this->assertSame($this->user->id, $entry->recorded_by);
        $this->assertSame('iv', $entry->route);
        $this->assertEquals(500, (float) $entry->intake_ml);
        $this->assertEquals(200, (float) $entry->output_ml);
    }

    public function test_fluid_entry_validates_route_and_amounts(): void
    {
        Livewire::actingAs($this->user)
            ->test(FluidChart::class, ['admission' => $this->admission])
            ->set('route', 'orally')
            ->set('intake_ml', -10)
            ->call('addEntry')
            ->assertHasErrors(['route', 'intake_ml']);

        $this->assertSame(0, FluidEntry::count());
    }

    public function test_fluid_totals_and_balance_render(): void
    {
        FluidEntry::create([
            'admission_id' => $this->admission->id, 'recorded_by' => $this->user->id,
            'recorded_at' => now(), 'route' => 'oral', 'intake_ml' => 1200, 'output_ml' => 900,
        ]);
        FluidEntry::create([
            'admission_id' => $this->admission->id, 'recorded_by' => $this->user->id,
            'recorded_at' => now()->subHour(), 'route' => 'iv', 'intake_ml' => 300, 'output_ml' => 100,
        ]);

        Livewire::actingAs($this->user)
            ->test(FluidChart::class, ['admission' => $this->admission])
            ->assertViewHas('intakeTotal', 1500.0)
            ->assertViewHas('outputTotal', 1000.0)
            ->assertViewHas('balance', 500.0)
            ->assertSee('1,500.0');
    }

    public function test_only_the_recorder_can_delete_an_entry(): void
    {
        $entry = FluidEntry::create([
            'admission_id' => $this->admission->id, 'recorded_by' => $this->user->id,
            'recorded_at' => now(), 'route' => 'oral', 'intake_ml' => 100,
        ]);

        $other = User::factory()->create();
        $other->branches()->attach($this->branch->id);

        Livewire::actingAs($other)
            ->test(FluidChart::class, ['admission' => $this->admission])
            ->call('deleteEntry', $entry->id);

        $this->assertDatabaseHas('fluid_entries', ['id' => $entry->id]);

        Livewire::actingAs($this->user)
            ->test(FluidChart::class, ['admission' => $this->admission])
            ->call('deleteEntry', $entry->id);

        $this->assertDatabaseMissing('fluid_entries', ['id' => $entry->id]);
    }

    // ── Discharge certificate ─────────────────────────────────────────────

    public function test_certificate_is_blocked_for_active_admissions(): void
    {
        $this->act()->get(route('app.admissions.certificate', $this->admission))
            ->assertStatus(409)
            ->assertSee('not been discharged');
    }

    public function test_certificate_is_blocked_while_money_is_owed(): void
    {
        $this->discharge();
        Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'branch_id' => $this->branch->id,
            'admission_id' => $this->admission->id,
            'gross_amount' => 3000,
            'payable_amount' => 3000,
            'amount' => 3000,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act()->get(route('app.admissions.certificate', $this->admission))
            ->assertStatus(409)
            ->assertSee('still outstanding');
    }

    public function test_certificate_prints_when_cleared(): void
    {
        $this->discharge();

        $this->act()->get(route('app.admissions.certificate', $this->admission))
            ->assertOk()
            ->assertSee('Discharge Certificate')
            ->assertSee('CLEARED')
            ->assertSee($this->patient->user->FullName())
            ->assertSee($this->admission->admission_no);
    }

    public function test_certificate_prints_after_waiver(): void
    {
        $this->discharge();
        $this->admission->update(['settlement_waiver_reason' => 'Charity case']);
        Billing::factory()->create([
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
            'branch_id' => $this->branch->id,
            'admission_id' => $this->admission->id,
            'gross_amount' => 3000,
            'payable_amount' => 3000,
            'amount' => 3000,
            'status' => Billing::STATUS_UNPAID,
        ]);

        $this->act()->get(route('app.admissions.certificate', $this->admission))
            ->assertOk()
            ->assertSee('Charity case');
    }

    public function test_discharged_list_links_to_the_certificate(): void
    {
        $this->discharge();

        $this->act()->get(route('app.admissions.index', ['status' => 'discharged']))
            ->assertOk()
            ->assertSee('/app/admissions/' . $this->admission->id . '/certificate')
            ->assertSee('Certificate');
    }
}
