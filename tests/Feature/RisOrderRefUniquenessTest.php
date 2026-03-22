<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use Tests\TestCase;

class RisOrderRefUniquenessTest extends TestCase
{
    // Feature: standalone-ris, Property 3: order_ref uniqueness
    public function test_generates_unique_order_refs_across_100_iterations(): void
    {
        $refs = collect(range(1, 100))->map(function () {
            return RisOrder::generateOrderRef();
        });

        // Assert all 100 refs are unique
        $uniqueCount = $refs->unique()->count();
        $this->assertEquals(100, $uniqueCount, 'Expected 100 unique order refs, but got ' . $uniqueCount);
    }
}
