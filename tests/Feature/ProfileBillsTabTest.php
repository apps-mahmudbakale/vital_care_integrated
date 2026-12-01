<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProfileBillsTabTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;
    private Branch $branch;
    private Patient $patient;
    private HmoPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);

        foreach (['read-billing', 'read-admission'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $this->staff->givePermissionTo(['read-billing', 'read-admission']);

        $this->plan = HmoPlan::factory()->create(['name' => 'NHIS', 'code' => 'NHIS']);
        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
    }

    private function bill(array $attrs = []): Billing
    {
        return Billing::factory()->create(array_merge([
            'user_id' => $this->patient->id,
            'payer_id' => $this->patient->id,
            'plan_id' => $this->plan->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'branch_id' => $this->branch->id,
            'bill_ref' => 'REF-' . uniqid(),
            'service' => 'laboratory:Full Blood Count',
        ], $attrs));
    }

    private function admission(): Admission
    {
        $ward = Ward::create(['name' => 'General Ward']);
        $bed = Bed::create(['ward_id' => $ward->id, 'name' => 'B1', 'price' => 5000, 'status' => 'available']);

        return Admission::create([
            'patient_id' => $this->patient->id,
            'ward_id' => $ward->id,
            'bed_id' => $bed->id,
            'status' => Admission::STATUS_ADMITTED,
            'admitted_at' => now()->subDay(),
            'branch_id' => $this->branch->id,
        ]);
    }

    private function act()
    {
        return $this->actingAs($this->staff)->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_patient_profile_shows_bills_tab(): void
    {
        $this->bill();

        $response = $this->act()->get(route('app.patients.show', $this->patient));

        $response->assertOk()
            ->assertSee('Full Blood Count')
            ->assertSee('NHIS');

        $bills = $response->viewData('bills');
        $this->assertSame(1, $bills['billings']->total());
        $this->assertSame($this->patient->id, $bills['billActions']['patient_id']);
    }

    public function test_patient_profile_uses_patient_id_not_user_id_for_bills(): void
    {
        // Charges are recorded against patients.id (see BillingService::createCharge).
        $this->bill(['service' => 'laboratory:Recorded Bill']);
        $this->bill([
            'service' => 'laboratory:Wrong Id Bill',
            'user_id' => $this->patient->user_id,
            'payer_id' => $this->patient->user_id,
        ]);

        $response = $this->act()->get(route('app.patients.show', $this->patient));
        $billings = $response->viewData('bills')['billings'];

        $this->assertSame(1, $billings->total());
        $this->assertSame('laboratory:Recorded Bill', $billings->first()->service);
    }

    public function test_patient_bills_tab_defaults_to_unsettled(): void
    {
        $this->bill(['service' => 'laboratory:Pending Test']);
        $this->bill(['service' => 'laboratory:Settled Test', 'status' => Billing::STATUS_PAID]);

        $response = $this->act()->get(route('app.patients.show', $this->patient));
        $bills = $response->viewData('bills');

        $this->assertSame(1, $bills['billings']->total());
        $this->assertStringContainsString('Pending Test', $bills['billings']->first()->service);
    }

    public function test_patient_bills_tab_can_filter_paid_and_by_category(): void
    {
        $this->bill(['service' => 'laboratory:Pending Test']);
        $this->bill(['service' => 'pharmacy:Settled Drug', 'status' => Billing::STATUS_PAID]);

        $paid = $this->act()->get(route('app.patients.show', ['patient' => $this->patient, 'status' => 'paid']));
        $this->assertSame(1, $paid->viewData('bills')['billings']->total());
        $this->assertStringContainsString('Settled Drug', $paid->viewData('bills')['billings']->first()->service);

        $lab = $this->act()->get(route('app.patients.show', ['patient' => $this->patient, 'category' => 'laboratory']));
        $this->assertSame(1, $lab->viewData('bills')['billings']->total());
    }

    public function test_admission_profile_bills_tab_only_shows_that_admission(): void
    {
        $admission = $this->admission();
        $this->bill(['admission_id' => $admission->id, 'service' => 'bed:Bed Charge']);
        $this->bill(['service' => 'laboratory:Outpatient Test']);

        $response = $this->act()->get(route('app.admissions.show', $admission));

        $response->assertOk()->assertSee('Bed Charge');
        $bills = $response->viewData('bills');
        $this->assertSame(1, $bills['billings']->total());
        $this->assertSame($admission->id, $bills['billActions']['admission_id']);
        $this->assertFalse($response->viewData('bills')['billings']->contains('service', 'laboratory:Outpatient Test'));
    }

    public function test_bills_tab_offers_transfer_for_insurance_bills(): void
    {
        $bill = $this->bill();

        $response = $this->act()->get(route('app.patients.show', $this->patient));

        $response->assertSee(route('app.insurance.authorize', $bill), false);
        $response->assertSee('Transfer to sponsor');
    }

    public function test_fragment_supports_profile_modes(): void
    {
        $this->bill();

        $response = $this->act()->get(route('app.insurance.bills.fragment', [
            'mode' => 'profile',
            'patient_id' => $this->patient->id,
        ]));

        $response->assertOk()->assertSee('bills-results', false);
        $this->assertSame(1, $response->viewData('billings')->total());
    }
}
