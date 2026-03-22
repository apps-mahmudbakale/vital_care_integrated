<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use App\Livewire\Ris\RisWorklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisWorklistFilterTest extends TestCase
{
    use RefreshDatabase;

    // Feature: standalone-ris, Property 16: Worklist filter correctness
    public function test_worklist_filter_correctness(): void
    {
        // Create a branch
        $branch = \App\Models\Branch::factory()->create();

        // Seed 100 orders with random statuses/categories/priorities
        foreach (range(1, 100) as $_) {
            $status = fake()->randomElement(['Pending', 'Assigned', 'Reported', 'Completed']);
            RisOrder::factory()->create([
                'branch_id' => $branch->id,
                'status' => $status,
                'priority' => fake()->randomElement(['Routine', 'Urgent', 'STAT']),
            ]);
        }

        // Test single-filter combinations
        $statuses = ['Pending', 'Assigned', 'Reported', 'Completed'];
        $priorities = ['Routine', 'Urgent', 'STAT'];

        // Test status filter
        foreach ($statuses as $status) {
            $worklist = new RisWorklist();
            $worklist->status = $status;
            session(['active_branch_id' => $branch->id]);

            $results = $worklist->getFilteredQuery()->get();

            // Verify every returned order satisfies the filter
            foreach ($results as $order) {
                $this->assertEquals($status, $order->status, "Expected all returned orders to have status {$status}");
            }

            // Verify no matching order is omitted
            $allMatching = RisOrder::where('branch_id', $branch->id)
                ->where('status', $status)
                ->count();
            $this->assertEquals($allMatching, $results->count(), "Expected all matching orders to be returned");
        }

        // Test priority filter
        foreach ($priorities as $priority) {
            $worklist = new RisWorklist();
            $worklist->priority = $priority;
            session(['active_branch_id' => $branch->id]);

            $results = $worklist->getFilteredQuery()->get();

            // Verify every returned order satisfies the filter
            foreach ($results as $order) {
                $this->assertEquals($priority, $order->priority, "Expected all returned orders to have priority {$priority}");
            }

            // Verify no matching order is omitted
            $allMatching = RisOrder::where('branch_id', $branch->id)
                ->where('priority', $priority)
                ->count();
            $this->assertEquals($allMatching, $results->count(), "Expected all matching orders to be returned");
        }
    }
}
