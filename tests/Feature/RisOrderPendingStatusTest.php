<?php

namespace Tests\Feature;

use App\Models\RisOrder;
use Tests\TestCase;

class RisOrderPendingStatusTest extends TestCase
{
    // Feature: standalone-ris, Property 5: New orders start as Pending
    public function test_new_orders_default_to_pending_status(): void
    {
        // Create 100 orders via factory and assert each has status === 'Pending'
        foreach (range(1, 100) as $_) {
            $order = RisOrder::factory()->create();
            $this->assertEquals('Pending', $order->status, 'Expected new order to have status Pending');
        }
    }
}
