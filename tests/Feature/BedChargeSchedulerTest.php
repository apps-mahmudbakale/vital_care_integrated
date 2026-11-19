<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Billing;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\ServiceItemCost;
use App\Models\Ward;
use App\Services\Billing\BedChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BedChargeSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Ward $ward;
    private Bed $bed;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->ward = Ward::create(['name' => 'General']);
        $this->bed = Bed::create([
            'ward_id' => $this->ward->id,
            'name' => 'G-01',
            'price' => 5000,
            'status' => 'occupied',
        ]);
        $this->patient = Patient::factory()->create([
            'branch_id' => $this->branch->id,
            'hmo_plan_id' => null,
        ]);
    }

    private function admit(string $admittedAt = '-3 days'): Admission
    {
        return Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => $this->ward->id,
            'bed_id' => $this->bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->parse($admittedAt)->startOfDay()->addHours(9),
            'branch_id' => $this->branch->id,
        ]);
    }

    private function service(): BedChargeService
    {
        return app(BedChargeService::class);
    }

    public function test_bills_every_night_up_to_today(): void
    {
        $admission = $this->admit('-3 days');

        $created = $this->service()->chargeThrough($admission);

        // 4 nights (admit day .. today), one bed line each, no nursing tariff configured.
        $this->assertSame(4, $created->count());
        $this->assertSame(4, Billing::where('bill_ref', 'like', "BED-CHARGE-{$admission->id}-%")->count());
        $this->assertSame(0, Billing::where('bill_ref', 'like', "NURSING-{$admission->id}-%")->count());
        $this->assertEquals(5000, (float) $created->first()->payable_amount);
        $this->assertSame($admission->id, $created->first()->admission_id);
    }

    public function test_rerunning_creates_no_duplicates(): void
    {
        $admission = $this->admit('-2 days');

        $this->service()->chargeThrough($admission);
        $again = $this->service()->chargeThrough($admission);

        $this->assertTrue($again->isEmpty());
        $this->assertSame(3, Billing::where('admission_id', $admission->id)->count());
    }

    public function test_charges_only_unbilled_days_on_catch_up(): void
    {
        $admission = $this->admit('-5 days');

        $this->service()->chargeThrough($admission, now()->subDays(3));

        $this->assertSame(3, Billing::where('admission_id', $admission->id)->count());
        $this->assertSame(now()->subDays(3)->toDateString(), $admission->fresh()->bed_charged_through->toDateString());

        $rest = $this->service()->chargeThrough($admission);

        $this->assertSame(3, $rest->count());
        $this->assertSame(6, Billing::where('admission_id', $admission->id)->count());
    }

    public function test_bed_charged_through_prevents_rescanning_old_days(): void
    {
        $admission = $this->admit('-4 days');
        $admission->forceFill(['bed_charged_through' => now()->subDays(2)->toDateString()])->saveQuietly();

        $created = $this->service()->chargeThrough($admission);

        $refs = $created->pluck('bill_ref')->all();
        $this->assertSame([
            'BED-CHARGE-' . $admission->id . '-' . now()->subDay()->format('Ymd'),
            'BED-CHARGE-' . $admission->id . '-' . now()->format('Ymd'),
        ], $refs);
    }

    public function test_nursing_line_uses_the_plan_component(): void
    {
        $plan = HmoPlan::factory()->default()->create(['name' => 'Self Pay']);
        $this->patient->update(['hmo_plan_id' => $plan->id]);

        $item = $this->bed->serviceItem()->firstOrFail();
        ServiceItemCost::create([
            'service_item_id' => $item->id,
            'plan_id' => $plan->id,
            'price' => 5000,
            'other' => 1500,
            'co_pay' => 100,
            'is_covered' => true,
        ]);

        $admission = $this->admit('-1 day');

        $this->service()->chargeThrough($admission);

        $bedLine = Billing::where('bill_ref', 'BED-CHARGE-' . $admission->id . '-' . now()->format('Ymd'))->first();
        $nursingLine = Billing::where('bill_ref', 'NURSING-' . $admission->id . '-' . now()->format('Ymd'))->first();

        $this->assertEquals(5000, (float) $bedLine->gross_amount);
        $this->assertNotNull($nursingLine);
        $this->assertEquals(1500, (float) $nursingLine->gross_amount);
        $this->assertSame('nursing:G-01', $nursingLine->service);
    }

    public function test_command_bills_active_admissions_and_is_idempotent(): void
    {
        $admission = $this->admit('-2 days');

        $this->artisan('app:charge-daily-bed-fees')->assertSuccessful();

        $this->assertSame(3, Billing::where('admission_id', $admission->id)->count());

        $this->artisan('app:charge-daily-bed-fees')->assertSuccessful();

        $this->assertSame(3, Billing::where('admission_id', $admission->id)->count());
    }

    public function test_command_accepts_a_backfill_date(): void
    {
        $admission = $this->admit('-6 days');

        $this->artisan('app:charge-daily-bed-fees', ['--date' => now()->subDays(4)->toDateString()])
            ->assertSuccessful();

        $this->assertSame(3, Billing::where('admission_id', $admission->id)->count());
        $this->assertSame(now()->subDays(4)->toDateString(), $admission->fresh()->bed_charged_through->toDateString());
    }

    public function test_command_skips_discharged_admissions(): void
    {
        $admission = $this->admit('-2 days');
        $admission->update(['status' => Admission::STATUS_DISCHARGED, 'discharged_at' => now()]);

        $this->artisan('app:charge-daily-bed-fees')->assertSuccessful();

        $this->assertSame(0, Billing::where('admission_id', $admission->id)->count());
    }

    public function test_discharge_bills_the_remaining_days(): void
    {
        $admission = $this->admit('-3 days');

        $this->service()->chargeThrough($admission, now()->subDays(2));

        $this->service()->chargeThrough($admission);

        $this->assertSame(4, Billing::where('admission_id', $admission->id)->count());
    }
}
