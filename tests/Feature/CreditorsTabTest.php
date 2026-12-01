<?php

namespace Tests\Feature;

use App\Models\Billing;
use App\Models\Branch;
use App\Models\HmoPlan;
use App\Models\Patient;
use App\Models\SponsorPayment;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditorsTabTest extends TestCase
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

    private function creditPlan(string $name, float $covered, float $received): HmoPlan
    {
        $plan = HmoPlan::factory()->create(['name' => $name]);
        $patient = $this->patient('Plan', 'Member', $plan);

        Billing::factory()->create([
            'user_id' => $patient->user_id,
            'payer_id' => $patient->user_id,
            'branch_id' => $this->branch->id,
            'plan_id' => $plan->id,
            'is_insurance_bill' => true,
            'is_approved' => true,
            'gross_amount' => $covered,
            'covered_amount' => $covered,
            'payable_amount' => 0,
            'amount' => 0,
        ]);

        SponsorPayment::create([
            'plan_id' => $plan->id,
            'received_at' => now()->toDateString(),
            'amount' => $received,
            'allocated_amount' => 0,
            'is_capitation' => false,
            'received_by' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'reference' => 'CREDIT-' . $plan->id,
        ]);

        return $plan;
    }

    public function test_creditors_tab_shows_patient_wallet_credits_and_plan_credit_balances(): void
    {
        $walletPatient = $this->patient('Alice', 'Credit');
        Wallet::create([
            'patient_id' => $walletPatient->id,
            'balance' => 1250,
        ]);

        $zeroPatient = $this->patient('Zero', 'Wallet');
        Wallet::create([
            'patient_id' => $zeroPatient->id,
            'balance' => 0,
        ]);

        $plan = $this->creditPlan('NHIS Credit', 500, 900);

        $response = $this->act()->get(route('app.billing.index'));

        $response->assertOk()
            ->assertSee('Alice Credit')
            ->assertSee(route('app.patients.show', $walletPatient), false)
            ->assertSee('1,250.00')
            ->assertSee('NHIS Credit')
            ->assertSee('400.00')
            ->assertSee('Plan')
            ->assertSee('Request For Refund')
            ->assertSee(route('app.billing.creditors.refund.form', $walletPatient), false)
            ->assertSee('Fee For Service')
            ->assertSee(route('app.billing.new-payment', ['plan_id' => $plan->id]), false);

        $creditors = $response->viewData('creditors')->items();

        $this->assertCount(2, $creditors);
        $this->assertSame('patient', $creditors[0]->type);
        $this->assertSame($walletPatient->id, $creditors[0]->patient->id);
        $this->assertEquals(1250, $creditors[0]->credit_amount);
        $this->assertSame('plan', $creditors[1]->type);
        $this->assertSame($plan->id, $creditors[1]->plan->id);
        $this->assertEquals(400, $creditors[1]->credit_amount);
    }

    public function test_creditors_tab_hides_zero_wallet_balances_and_debtor_plans(): void
    {
        $zeroPatient = $this->patient('No', 'Credit');
        Wallet::create([
            'patient_id' => $zeroPatient->id,
            'balance' => -25,
        ]);

        // Covered 500 but only 100 received leaves the plan owing 400.
        $this->creditPlan('NHIS Debtor', 500, 100);

        $response = $this->act()->get(route('app.billing.index'));

        $response->assertOk();
        $this->assertCount(0, $response->viewData('creditors')->items());
    }

    public function test_creditors_tab_filters_patient_wallets_and_plan_credits(): void
    {
        $planA = $this->creditPlan('Plan A Credit', 500, 600);
        $planB = $this->creditPlan('Plan B Credit', 500, 700);

        $target = $this->patient('Creditor', 'Target');
        Wallet::create([
            'patient_id' => $target->id,
            'balance' => 250,
        ]);

        $noFilter = $this->act()->get(route('app.billing.index'));
        $this->assertCount(3, $noFilter->viewData('creditors')->items());

        $byPlan = $this->act()->get(route('app.billing.index', ['creditor_plan_id' => $planB->id]));
        $planRows = $byPlan->viewData('creditors')->items();
        $this->assertCount(1, $planRows);
        $this->assertSame($planB->id, $planRows[0]->plan->id);

        $byPatient = $this->act()->get(route('app.billing.index', ['creditor_patient_id' => $target->id]));
        $patientRows = $byPatient->viewData('creditors')->items();
        $this->assertCount(1, $patientRows);
        $this->assertSame($target->id, $patientRows[0]->patient->id);

        $this->assertSame($planA->id, HmoPlan::where('name', 'Plan A Credit')->first()->id);
    }

    public function test_patient_creditor_can_request_a_refund(): void
    {
        $patient = $this->patient('Refund', 'Requester');
        $wallet = Wallet::create([
            'patient_id' => $patient->id,
            'balance' => 800,
        ]);

        $this->act()->get(route('app.billing.creditors.refund.form', $patient))
            ->assertOk()
            ->assertSee('Request Refund')
            ->assertSee('Available wallet credit')
            ->assertSee('800.00');

        $this->act()->postJson(route('app.billing.creditors.refund.store', $patient), [
            'amount' => 300,
            'notes' => 'Cash refund',
        ])
            ->assertOk()
            ->assertJsonPath('notify.type', 'success');

        $this->assertDatabaseHas('refund_requests', [
            'patient_id' => $patient->id,
            'wallet_id' => $wallet->id,
            'amount' => 300.00,
            'status' => 'pending',
            'notes' => 'Cash refund',
        ]);

        // The request is pending approval, so the wallet credit stays until then.
        $this->assertEquals(800, (float) $wallet->fresh()->balance);
    }
}
