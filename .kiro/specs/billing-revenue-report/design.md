# Design Document

## Overview

Add a "Revenue Report" tab to the existing Billing Report page (`/reports/billing`). The tab renders a standalone view at `/reports/revenue` that aggregates payment data with filters for date range, cash point, payment method, and branch (super-admin only).

The implementation is entirely server-side: a new `ReportController::revenue()` method (already scaffolded) queries the `payments` and `billings` tables, applies request filters, and returns data to a Blade view. No Livewire component is needed — the filter form uses a standard GET request.

---

## Architecture

### Affected Files

| File | Change |
|------|--------|
| `routes/web.php` | Add `GET /reports/revenue` → `app.reports.revenue` |
| `app/Http/Controllers/ReportController.php` | Refactor `revenue()` to apply all filters + branch scoping |
| `resources/views/reports/billing.blade.php` | Add tab navigation linking to revenue report |
| `resources/views/reports/revenue.blade.php` | New view — filters, summary cards, charts, tables |

### Models Used

- `App\Models\Payment` — `paying_amount`, `cashpoint_id`, `payment_method_id`, `created_at`
- `App\Models\Billing` — `service`, `amount`, `branch_id`, `status`
- `App\Models\CashPoint` — `id`, `name`
- `App\Models\PaymentMethod` — `id`, `name`
- `App\Models\Branch` — `id`, `name` (for super-admin filter)

---

## Controller Design

### `ReportController::revenue(Request $request)`

**Query logic:**

```php
// 1. Parse filters
$startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
$endDate   = $request->input('end_date',   Carbon::now()->endOfMonth()->toDateString());
$cashpointId     = $request->input('cashpoint_id');
$paymentMethodId = $request->input('payment_method_id');
$branchId        = $request->input('branch_id');

// 2. Validate date order
if ($startDate > $endDate) {
    // return with error, restore previous valid range
}

// 3. Base payment query — join billings for branch scoping
$query = Payment::query()
    ->join('billings', 'payments.billing_id', '=', 'billings.id')
    ->whereBetween('payments.created_at', [$startDate, $endDate . ' 23:59:59']);

// 4. Branch scoping
if (!auth()->user()->hasRole('super-admin')) {
    $query->where('billings.branch_id', session('active_branch_id'));
} elseif ($branchId) {
    $query->where('billings.branch_id', $branchId);
}

// 5. Optional filters
if ($cashpointId)     $query->where('payments.cashpoint_id', $cashpointId);
if ($paymentMethodId) $query->where('payments.payment_method_id', $paymentMethodId);

// 6. Aggregations (clone base query for each)
$totalRevenue      = (clone $query)->sum('payments.paying_amount');
$dailyRevenue      = (clone $query)->selectRaw('DATE(payments.created_at) as date, SUM(paying_amount) as total')
                        ->groupBy('date')->orderBy('date')->get();
$revenueByMethod   = (clone $query)->selectRaw('payment_method_id, SUM(paying_amount) as total, COUNT(*) as count')
                        ->groupBy('payment_method_id')->get();
$revenueByCashpoint = (clone $query)->selectRaw('cashpoint_id, SUM(paying_amount) as total, COUNT(*) as count')
                        ->groupBy('cashpoint_id')->get();
$revenueByService  = (clone $query)->selectRaw('billings.service, SUM(payments.paying_amount) as total, COUNT(*) as count')
                        ->groupBy('billings.service')->get();
```

**Data passed to view:**
- `total_revenue`, `daily_revenue`, `revenue_by_method`, `revenue_by_cashpoint`, `revenue_by_service`
- `cash_points`, `payment_methods`, `branches` (for filter dropdowns)
- `start_date`, `end_date`, `cashpoint_id`, `payment_method_id`, `branch_id` (active filter values)
- `is_super_admin` (boolean)

---

## View Design

### `reports/billing.blade.php` — Tab Navigation

Add a Bootstrap tab nav above the existing content:

```html
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link active" href="{{ route('app.reports.billing') }}">Billing Overview</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="{{ route('app.reports.revenue') }}">Revenue Report</a>
    </li>
</ul>
```

### `reports/revenue.blade.php` — Layout

```
┌─────────────────────────────────────────────────────┐
│  Billing Report                          [Back]      │
│  ┌──────────────┬──────────────────────────────┐    │
│  │ Billing Ovw  │ Revenue Report (active)       │    │
│  └──────────────┴──────────────────────────────┘    │
│                                                      │
│  ┌─ Filters ──────────────────────────────────────┐ │
│  │  Start Date | End Date | Cash Point | Method   │ │
│  │  [Branch - super-admin only]       [Filter]    │ │
│  └────────────────────────────────────────────────┘ │
│                                                      │
│  ┌─ Total Revenue ─┐                                 │
│  │  ₦ X,XXX,XXX    │                                 │
│  └─────────────────┘                                 │
│                                                      │
│  ┌─ Daily Revenue Chart (bar) ─────────────────────┐ │
│  └─────────────────────────────────────────────────┘ │
│                                                      │
│  ┌─ By Method ──────┐  ┌─ By Cash Point ───────────┐ │
│  │  Doughnut chart  │  │  Table: name/count/total  │ │
│  │  + table         │  └───────────────────────────┘ │
│  └──────────────────┘                                │
│                                                      │
│  ┌─ By Service ────────────────────────────────────┐ │
│  │  Table: service / count / total                 │ │
│  └─────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────┘
```

---

## Route

```php
Route::get('/revenue', [ReportController::class, 'revenue'])->name('revenue');
// Full name: app.reports.revenue
// URL: /reports/revenue
```

---

## Correctness Properties

1. **Branch isolation**: A non-super-admin user MUST never see payments from a branch other than their `session('active_branch_id')`.
2. **Date range inclusivity**: Payments on `start_date` and `end_date` (full day) MUST be included.
3. **Filter independence**: Each filter (cash point, payment method, branch) MUST be independently applicable and combinable.
4. **Total consistency**: `total_revenue` MUST equal the sum of all `paying_amount` values in `daily_revenue`.
5. **Empty state**: When no payments match the filters, all aggregations MUST return zero/empty without errors.
6. **Date validation**: If `start_date > end_date`, the controller MUST return a validation error and NOT execute the revenue queries.
