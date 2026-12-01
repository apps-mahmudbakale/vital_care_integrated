<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Patient;
use App\Models\RefundRequest;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefundsToApproveTest extends TestCase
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

    private function patient(string $firstname, string $lastname): Patient
    {
        $user = User::factory()->create([
            'firstname' => $firstname,
            'lastname' => $lastname,
        ]);

        return Patient::factory()->create([
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    private function refund(Patient $patient, Wallet $wallet, float $amount, string $status = 'pending'): RefundRequest
    {
        return RefundRequest::create([
            'patient_id' => $patient->id,
            'wallet_id' => $wallet->id,
            'amount' => $amount,
            'status' => $status,
            'requested_by' => $this->staff->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_refunds_to_approve_lists_only_pending_requests(): void
    {
        $pendingPatient = $this->patient('Pending', 'Refund');
        $pendingWallet = Wallet::create(['patient_id' => $pendingPatient->id, 'balance' => 450]);
        $pending = $this->refund($pendingPatient, $pendingWallet, 450);

        $donePatient = $this->patient('Already', 'Approved');
        $doneWallet = Wallet::create(['patient_id' => $donePatient->id, 'balance' => 100]);
        $this->refund($donePatient, $doneWallet, 100, RefundRequest::STATUS_APPROVED);

        $this->act()->get(route('app.billing.refunds'))
            ->assertOk()
            ->assertSee('Pending Refund')
            ->assertSee('450.00')
            ->assertSee(route('app.billing.refunds.resolve', $pending), false)
            ->assertSee(route('app.billing.refunds.decline', $pending), false)
            ->assertDontSee('Already Approved');

        $refunds = $this->act()->get(route('app.billing.refunds'))->viewData('refunds');
        $this->assertCount(1, $refunds->items());
    }

    public function test_resolving_a_refund_deducts_the_wallet_and_writes_a_transaction(): void
    {
        $patient = $this->patient('Resolve', 'Me');
        $wallet = Wallet::create(['patient_id' => $patient->id, 'balance' => 800]);
        $refund = $this->refund($patient, $wallet, 300);

        $this->act()->postJson(route('app.billing.refunds.resolve', $refund))
            ->assertOk()
            ->assertJsonPath('notify.type', 'success');

        $this->assertEquals(500, (float) $wallet->fresh()->balance);
        $this->assertDatabaseHas('refund_requests', [
            'id' => $refund->id,
            'status' => RefundRequest::STATUS_APPROVED,
            'approved_by' => $this->staff->id,
        ]);
        $this->assertDatabaseHas('wallet_transaction', [
            'wallet_id' => $wallet->id,
            'transaction_type' => 'refund',
            'transaction_amount' => 300,
            'recorded_by' => $this->staff->id,
        ]);

        // A second approval cannot debit the wallet twice.
        $this->act()->postJson(route('app.billing.refunds.resolve', $refund))
            ->assertStatus(422);

        $this->assertEquals(500, (float) $wallet->fresh()->balance);
        $this->assertSame(1, WalletTransaction::where('wallet_id', $wallet->id)->count());
    }

    public function test_declining_a_refund_keeps_the_wallet_credit(): void
    {
        $patient = $this->patient('Decline', 'Me');
        $wallet = Wallet::create(['patient_id' => $patient->id, 'balance' => 700]);
        $refund = $this->refund($patient, $wallet, 200);

        $this->act()->postJson(route('app.billing.refunds.decline', $refund))
            ->assertOk()
            ->assertJsonPath('notify.type', 'success');

        $this->assertDatabaseHas('refund_requests', [
            'id' => $refund->id,
            'status' => RefundRequest::STATUS_DECLINED,
        ]);
        $this->assertEquals(700, (float) $wallet->fresh()->balance);

        $this->act()->get(route('app.billing.refunds'))
            ->assertOk()
            ->assertDontSee('Decline Me');
    }
}
