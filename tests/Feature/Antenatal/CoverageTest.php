<?php

namespace Tests\Feature\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\AntenatalPackageItem;
use App\Models\AntenatalPackageUsage;
use App\Models\AntenatalVisit;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\HmoPlan;
use App\Models\LabCategory;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use App\Models\User;
use App\Services\AntenatalEnrollmentService;
use App\Services\AntenatalService;
use App\Services\Billing\BillingService;
use App\Services\ChartingService;
use App\Services\ServiceRequestHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverageTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Patient $patient;
    private AntenatalPackage $package;
    private LabTest $labTest;
    private Drug $drug;
    private AntenatalEnrollment $enrollment;
    private BillingService $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        session(['active_branch_id' => $this->branch->id]);
        $this->actingAs(User::factory()->create());

        HmoPlan::factory()->selfPay()->create(['name' => 'Self Pay']);
        $this->billing = app(BillingService::class);

        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);

        $this->labTest = LabTest::create([
            'lab_category_id' => LabCategory::create(['name' => 'ANC Labs ' . uniqid()])->id,
            'name' => 'Full Blood Count ' . uniqid(),
            'price' => 500,
        ]);
        $this->seedServiceItem($this->labTest, 'lab', 500);

        $this->drug = Drug::create([
            'drug_category_id' => DrugCategory::create(['name' => 'ANC Drugs ' . uniqid()])->id,
            'name' => 'Folic Acid ' . uniqid(),
            'price' => 200,
            'threshold' => 10,
            'is_active' => true,
        ]);
        $this->seedServiceItem($this->drug, 'pharmacy', 200);

        $this->package = AntenatalPackage::create([
            'name' => 'ANC Package ' . uniqid(),
            'price' => 5000,
            'status' => true,
        ]);

        $this->enrollment = app(AntenatalEnrollmentService::class)->create([
            'patient_id' => $this->patient->id,
            'antenatal_package_id' => $this->package->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    private function seedServiceItem($serviceable, string $category, float $price): ServiceItem
    {
        $item = ServiceItem::firstOrCreate(
            [
                'serviceable_type' => $serviceable->getMorphClass(),
                'serviceable_id' => $serviceable->id,
            ],
            ['description' => $serviceable->name, 'category' => $category]
        );

        ServiceItemCost::updateOrCreate(
            ['service_item_id' => $item->id, 'plan_id' => $this->billing->defaultPlan()->id],
            ['price' => $price, 'co_pay' => 100, 'is_covered' => true]
        );

        return $item;
    }

    private function addCoveredItem(?int $limit, $serviceable = null): AntenatalPackageItem
    {
        $serviceable ??= $this->labTest;

        return AntenatalPackageItem::create([
            'antenatal_package_id' => $this->package->id,
            'itemable_type' => $serviceable->getMorphClass(),
            'itemable_id' => $serviceable->id,
            'limit' => $limit,
        ]);
    }

    private function packageCharge(): Billing
    {
        return Billing::where('bill_ref', $this->enrollment->bill_ref)
            ->whereRaw('LOWER(service) LIKE ?', ['antenatal:%'])
            ->firstOrFail();
    }

    private function markPackagePaid(): void
    {
        $charge = $this->packageCharge();
        $this->billing->settle($charge, (float) $charge->payable_amount);
    }

    private function chargeLab(string $ref): Billing
    {
        return app(ServiceRequestHandler::class)->handleServiceRequest(
            $this->labTest->name,
            $this->patient->id,
            'laboratory',
            $ref,
            1,
            $this->labTest,
            $this->enrollment
        );
    }

    public function test_enrolment_charge_goes_through_billing_service_with_a_synced_tariff(): void
    {
        $charge = $this->packageCharge();
        $item = ServiceItem::where('serviceable_type', $this->package->getMorphClass())
            ->where('serviceable_id', $this->package->id)
            ->firstOrFail();
        $cost = ServiceItemCost::where('service_item_id', $item->id)
            ->where('plan_id', $this->billing->defaultPlan()->id)
            ->firstOrFail();

        $this->assertSame('antenatal:' . $this->package->name, $charge->service);
        $this->assertSame($item->id, $charge->service_item_id);
        $this->assertSame(5000.0, (float) $charge->gross_amount);
        $this->assertSame(5000.0, (float) $charge->payable_amount);
        $this->assertSame(Billing::STATUS_UNPAID, $charge->status);
        $this->assertSame(5000.0, (float) $cost->price);
        $this->assertTrue((bool) $cost->is_covered);
    }

    public function test_unpaid_package_blocks_coverage(): void
    {
        $this->addCoveredItem(2);

        $decision = app(AntenatalService::class)->checkCoverage(
            $this->patient->id,
            'laboratory',
            $this->labTest->id
        );

        $this->assertFalse($decision['covered']);
        $this->assertSame('unpaid_package', $decision['reason']);
    }

    public function test_covered_service_is_zero_rated_and_records_one_usage(): void
    {
        $item = $this->addCoveredItem(2);
        $this->markPackagePaid();

        $charge = $this->chargeLab('ANC-VISIT-REF-1');

        $this->assertSame(500.0, (float) $charge->gross_amount);
        $this->assertSame(0.0, (float) $charge->covered_amount);
        $this->assertSame(0.0, (float) $charge->payable_amount);
        $this->assertSame(100, $charge->co_pay_snapshot);
        $this->assertFalse($charge->is_insurance_bill);
        $this->assertSame(Billing::STATUS_PAID, $charge->status);

        $usage = AntenatalPackageUsage::firstOrFail();
        $this->assertSame($this->enrollment->id, $usage->antenatal_enrollment_id);
        $this->assertSame($item->id, $usage->antenatal_package_item_id);
        $this->assertSame($this->patient->id, $usage->patient_id);
        $this->assertSame($charge->id, $usage->billing_id);
        $this->assertSame('laboratory', $usage->service_type);
        $this->assertSame($this->labTest->id, $usage->service_id);
        $this->assertSame(1, $usage->quantity);

        $decision = app(AntenatalService::class)->checkCoverage(
            $this->patient->id,
            'laboratory',
            $this->labTest->id
        );
        $this->assertTrue($decision['covered']);
        $this->assertSame(1, $decision['usage']);
    }

    public function test_finite_limit_blocks_further_coverage_and_bills_full_price(): void
    {
        $this->addCoveredItem(1);
        $this->markPackagePaid();

        $first = $this->chargeLab('ANC-VISIT-REF-2');
        $this->assertSame(0.0, (float) $first->payable_amount);

        $decision = app(AntenatalService::class)->checkCoverage(
            $this->patient->id,
            'laboratory',
            $this->labTest->id
        );
        $this->assertFalse($decision['covered']);
        $this->assertSame('limit_exceeded', $decision['reason']);
        $this->assertSame(1, $decision['limit']);
        $this->assertSame(1, $decision['usage']);

        $second = $this->chargeLab('ANC-VISIT-REF-3');
        $this->assertSame(500.0, (float) $second->payable_amount);
        $this->assertSame(Billing::STATUS_UNPAID, $second->status);
        $this->assertSame(1, AntenatalPackageUsage::count());
    }

    public function test_null_limit_means_unlimited_coverage(): void
    {
        $this->addCoveredItem(null);
        $this->markPackagePaid();

        for ($i = 1; $i <= 4; $i++) {
            $charge = $this->chargeLab('ANC-UNLIMITED-' . $i);
            $this->assertSame(0.0, (float) $charge->payable_amount);
        }

        $decision = app(AntenatalService::class)->checkCoverage(
            $this->patient->id,
            'laboratory',
            $this->labTest->id
        );
        $this->assertTrue($decision['covered']);
        $this->assertSame('unlimited', $decision['usage']);
        $this->assertSame(4, AntenatalPackageUsage::count());
    }

    public function test_usage_data_reads_the_ledger_not_bill_rows(): void
    {
        $this->addCoveredItem(3);
        $this->markPackagePaid();

        // A bill row alone must not count as package usage.
        Billing::create([
            'service' => 'laboratory:Full Blood Count',
            'service_id' => $this->labTest->id,
            'user_id' => $this->patient->id,
            'payer_id' => $this->patient->id,
            'bill_ref' => 'DECOY-REF',
            'quantity' => 1,
            'amount' => 500,
            'status' => Billing::STATUS_PAID,
            'branch_id' => $this->branch->id,
        ]);

        $this->chargeLab('ANC-LEDGER-REF');

        $usage = app(AntenatalEnrollmentService::class)->usageData($this->enrollment);

        $this->assertCount(1, $usage);
        $this->assertSame(1, $usage[0]['used']);
        $this->assertSame(2, $usage[0]['remaining']);
        $this->assertSame(3, $usage[0]['limit']);
    }

    public function test_visit_charting_applies_coverage_to_labs_and_pharmacy(): void
    {
        $this->addCoveredItem(2);
        $this->addCoveredItem(1, $this->drug);
        $this->markPackagePaid();

        $visit = AntenatalVisit::factory()->create([
            'antenatal_enrollment_id' => $this->enrollment->id,
            'patient_id' => $this->patient->id,
            'branch_id' => $this->branch->id,
        ]);

        app(ChartingService::class)->store($visit, [
            'complaint' => '<p>Routine check</p>',
            'plan' => '<p>Review later</p>',
            'investigations' => [[
                'type' => 'lab',
                'id' => $this->labTest->id,
                'priority' => 'Regular',
                'status' => 'Pending',
            ]],
            'prescriptions' => [[
                'drug_id' => $this->drug->id,
                'dosage' => '1 tablet',
                'frequency' => 'BD',
                'duration' => '5',
                'duration_unit' => 'days',
            ]],
        ], $this->enrollment, $this->enrollment->bill_ref);

        $visitCharges = Billing::where('bill_ref', $this->enrollment->bill_ref)
            ->whereRaw('LOWER(service) NOT LIKE ?', ['antenatal:%'])
            ->get();

        $this->assertCount(2, $visitCharges);
        foreach ($visitCharges as $charge) {
            $this->assertSame(0.0, (float) $charge->payable_amount);
        }

        $this->assertSame(2, AntenatalPackageUsage::count());
        foreach (AntenatalPackageUsage::all() as $usage) {
            $this->assertSame($visit->id, $usage->antenatal_visit_id);
        }
    }
}
