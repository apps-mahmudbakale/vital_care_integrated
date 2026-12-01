<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivatePatientDebtorsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['is_active' => true]);
        $this->staff = User::factory()->create();
        $this->staff->branches()->attach($this->branch->id);
    }

    private function act()
    {
        return $this->actingAs($this->staff)
            ->withSession(['active_branch_id' => $this->branch->id]);
    }

    private function patient(string $firstname, string $lastname, ?HmoPlan $plan = null, ?Branch $branch = null): Patient
    {
        $user = User::factory()->create([
            'firstname' => $firstname,
            'lastname' => $lastname,
        ]);

        return Patient::factory()->create([
            'user_id' => $user->id,
            'branch_id' => ($branch ?? $this->branch)->id,
            'hmo_plan_id' => $plan?->id,
        ]);
    }

    public function test_private_debtors_list_patients_with_outstanding_self_pay_bills(): void
    {
        $anna = $this->patient('Anna', 'Debtor');
        $ben = $this->patient('Ben', 'Debtor');

        Billing::factory()->forPatient($anna)->create([
            'service' => 'laboratory:Anna Bill',
            'payable_amount' => 500,
            'amount' => 500,
        ]);
        Billing::factory()->forPatient($ben)->create([
            'service' => 'laboratory:Ben Bill',
            'payable_amount' => 300,
            'amount' => 300,
        ]);
        Billing::factory()->forPatient($ben)->create([
            'status' => Billing::STATUS_PAID,
            'payable_amount' => 100,
            'amount' => 100,
        ]);
        Billing::factory()->forPatient($anna)->create([
            'is_insurance_bill' => true,
            'payable_amount' => 900,
            'amount' => 900,
        ]);

        $response = $this->act()->get(route('app.billing.index'));

        $response->assertOk()
            ->assertSee('Anna Debtor')
            ->assertSee(route('app.patients.show', $anna), false)
            ->assertSee('500.00')
            ->assertSee('Ben Debtor')
            ->assertSee('300.00');

        $debtors = $response->viewData('debtors');

        $this->assertCount(2, $debtors);
        $this->assertEquals(500, $debtors->first()->outstanding_amount);
        $this->assertSame($anna->id, $debtors->first()->patient->id);
    }

    public function test_private_debtors_also_resolve_legacy_user_id_charge_key(): void
    {
        $legacy = $this->patient('Legacy', 'Debtor');

        Billing::factory()->create([
            'user_id' => $legacy->user_id,
            'payer_id' => $legacy->user_id,
            'branch_id' => $this->branch->id,
            'payable_amount' => 450,
            'amount' => 450,
        ]);

        $response = $this->act()->get(route('app.billing.index'));

        $response->assertOk()->assertSee('Legacy Debtor')->assertSee('450.00');
        $this->assertCount(1, $response->viewData('debtors'));
    }

    public function test_private_debtors_filters_by_patient_plan_and_branch(): void
    {
        $plan = HmoPlan::factory()->create(['name' => 'Debtor Plan']);
        $otherBranch = Branch::factory()->create(['is_active' => true]);

        $target = $this->patient('Filter', 'Target', $plan);
        $other = $this->patient('Filter', 'Other');
        $elsewhere = $this->patient('Filter', 'Elsewhere', null, $otherBranch);

        foreach ([$target, $other, $elsewhere] as $patient) {
            Billing::factory()->forPatient($patient)->create([
                'payable_amount' => 700,
                'amount' => 700,
            ]);
        }

        $this->act()->get(route('app.billing.index', ['patient_id' => $other->id]))
            ->assertOk()
            ->assertDontSee('Filter Target')
            ->assertSee('Filter Other');

        $this->act()->get(route('app.billing.index', ['plan_id' => $plan->id]))
            ->assertOk()
            ->assertSee('Filter Target')
            ->assertDontSee('Filter Other');

        // The active-branch scope still applies, so another branch is excluded.
        $this->act()->get(route('app.billing.index', ['branch_id' => $otherBranch->id]))
            ->assertOk()
            ->assertDontSee('Filter Target')
            ->assertDontSee('Filter Elsewhere');

        $this->act()->get(route('app.billing.index', ['branch_id' => $this->branch->id]))
            ->assertOk()
            ->assertSee('Filter Target')
            ->assertSee('Filter Other');
    }
}
