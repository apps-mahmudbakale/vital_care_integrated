<?php

namespace Tests\Unit\Reports;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Support\Reports\PaymentMethodResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_resolve_from_both_legacy_representations(): void
    {
        $cash = PaymentMethod::create(['name' => 'Cash']);
        $resolver = app(PaymentMethodResolver::class);

        $this->assertSame('Cash', $resolver->name('Cash'));
        $this->assertSame('Cash', $resolver->name((string) $cash->id));
        $this->assertSame('Unknown', $resolver->name(null));
        $this->assertSame('Missing', $resolver->name('Missing'));
    }

    public function test_consolidation_merges_name_and_numeric_id_rows(): void
    {
        $cash = PaymentMethod::create(['name' => 'Cash']);
        $resolver = app(PaymentMethodResolver::class);

        $rows = collect([
            (object) ['payment_method' => 'Cash', 'total' => 600, 'count' => 1],
            (object) ['payment_method' => (string) $cash->id, 'total' => 400, 'count' => 2],
            (object) ['payment_method' => null, 'total' => 50, 'count' => 1],
        ]);

        $consolidated = $resolver->consolidate($rows);

        $this->assertCount(2, $consolidated);
        $this->assertSame('Cash', $consolidated->first()->method_name);
        $this->assertSame(1000.0, (float) $consolidated->first()->total);
        $this->assertSame(3, (int) $consolidated->first()->count);
        $this->assertSame('Unknown', $consolidated->last()->method_name);
    }

    public function test_filter_matches_name_and_numeric_id_without_matching_other_methods(): void
    {
        $cash = PaymentMethod::create(['name' => 'Cash']);
        $transfer = PaymentMethod::create(['name' => 'Transfer']);
        $resolver = app(PaymentMethodResolver::class);

        $query = Payment::query();
        $resolver->applyFilter($query, 'payments.payment_method', $cash->id);

        $sql = $query->toSql();
        $this->assertStringContainsString('payment_method', $sql);
        $this->assertContains('Cash', $query->getBindings());
        $this->assertContains((string) $cash->id, $query->getBindings());
        $this->assertNotContains($transfer->name, $query->getBindings());
    }
}
