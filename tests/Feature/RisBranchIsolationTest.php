<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Livewire\Ris\RisWorklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    // Feature: standalone-ris, Property 17: Branch isolation invariant
    public function test_branch_isolation_invariant(): void
    {
        // Create two branches
        $branchA = \App\Models\Branch::factory()->create();
        $branchB = \App\Models\Branch::factory()->create();

        // Create orders across two branches
        foreach (range(1, 50) as $_) {
            RisOrder::factory()->create(['branch_id' => $branchA->id]);
            RisOrder::factory()->create(['branch_id' => $branchB->id]);
        }

        // Test worklist for branch A
        $worklist = new RisWorklist();
        session(['active_branch_id' => $branchA->id]);

        $resultsA = $worklist->getFilteredQuery()->get();

        // Verify the worklist for branch A never returns orders from branch B
        foreach ($resultsA as $order) {
            $this->assertEquals($branchA->id, $order->branch_id, 'Expected all returned orders to belong to branch A');
            $this->assertNotEquals($branchB->id, $order->branch_id, 'Expected no orders from branch B to be returned');
        }

        // Test worklist for branch B
        $worklist = new RisWorklist();
        session(['active_branch_id' => $branchB->id]);

        $resultsB = $worklist->getFilteredQuery()->get();

        // Verify the worklist for branch B never returns orders from branch A
        foreach ($resultsB as $order) {
            $this->assertEquals($branchB->id, $order->branch_id, 'Expected all returned orders to belong to branch B');
            $this->assertNotEquals($branchA->id, $order->branch_id, 'Expected no orders from branch A to be returned');
        }
    }
}
