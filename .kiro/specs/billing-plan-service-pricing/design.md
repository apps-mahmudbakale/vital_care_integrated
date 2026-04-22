# Design Document — Billing Plan & Service Pricing

## Overview

This design introduces two new tables (`service_items`, `service_item_costs`) and their associated models, a seeder, helper methods on existing models, a controller, and an admin Blade UI. The existing `hmo_service_prices` table and `HasHmoPricing` trait are left untouched — this is an additive change.

---

## Database Schema

### `service_items`

```
id                  bigint unsigned PK auto_increment
description         varchar(255)
category            enum('lab','pharmacy','radiology','procedures','consumables','bed','consultation','antenatal','dialysis','vaccination')
serviceable_type    varchar(255)        -- e.g. App\Models\Drug
serviceable_id      bigint unsigned
created_at / updated_at

UNIQUE KEY (serviceable_type, serviceable_id)
```

### `service_item_costs`

```
id                  bigint unsigned PK auto_increment
service_item_id     bigint unsigned FK → service_items(id) ON DELETE CASCADE
plan_id             bigint unsigned FK → hmo_plans(id)     ON DELETE CASCADE
price               decimal(10,2)   DEFAULT 0
follow_up           decimal(10,2)   DEFAULT 0
theatre             decimal(10,2)   DEFAULT 0
anaesthesia         decimal(10,2)   DEFAULT 0
surgeon             decimal(10,2)   DEFAULT 0
other               decimal(10,2)   DEFAULT 0
co_pay              tinyint         DEFAULT 100   -- 0–100, patient's share %
capitated           tinyint(1)      DEFAULT 0
created_at / updated_at

UNIQUE KEY (plan_id, service_item_id)
```

---

## Models

### `App\Models\ServiceItem`

```php
protected $fillable = ['description', 'category', 'serviceable_type', 'serviceable_id'];

// Polymorphic parent
public function serviceable(): MorphTo

// Costs
public function costs(): HasMany          // all ServiceItemCost records
public function planCosts(): HasMany      // alias for eager-loading

// Helper
public function priceForPlan(HmoPlan|int $plan): ?ServiceItemCost
// → delegates to ServiceItemCost::lookup($this, $plan)
```

### `App\Models\ServiceItemCost`

```php
protected $fillable = [
    'service_item_id','plan_id','price','follow_up',
    'theatre','anaesthesia','surgeon','other','co_pay','capitated'
];

protected $casts = ['capitated' => 'boolean', 'price' => 'decimal:2', ...];

// Relationships
public function serviceItem(): BelongsTo
public function plan(): BelongsTo   // → HmoPlan via plan_id

// Static lookup with fallback chain
public static function lookup(ServiceItem $item, HmoPlan|int $plan): self
// 1. Try exact plan match
// 2. Fall back to self-pay plan (HmoPlan where is_insurance = false, lowest id)
// 3. Return new unsaved instance with price from serviceable->price ?? 0
```

### Additions to existing models

Each of the following gets one new method (no other changes):

| Model | Addition |
|---|---|
| `Drug` | `public function serviceItem(): MorphOne` |
| `LabTest` | `public function serviceItem(): MorphOne` |
| `RadiologyTest` | `public function serviceItem(): MorphOne` |
| `Procedure` | `public function serviceItem(): MorphOne` |
| `Consumable` | `public function serviceItem(): MorphOne` |
| `Bed` | `public function serviceItem(): MorphOne` |

### Additions to `HmoPlan`

```php
public function serviceItemCosts(): HasMany        // → ServiceItemCost
public function serviceItems(): BelongsToMany      // via service_item_costs pivot
    ->withPivot('price','co_pay','capitated','theatre','anaesthesia','surgeon','follow_up','other')
```

### Addition to `Patient`

```php
public function activePlan(): HmoPlan
// Returns $this->hmoPlan if hmo_plan_id is set,
// otherwise returns HmoPlan::where('is_insurance', false)->orderBy('id')->first()
```

---

## Migrations

Two migrations, in order:

1. `create_service_items_table` — creates `service_items` with unique on `(serviceable_type, serviceable_id)`
2. `create_service_item_costs_table` — creates `service_item_costs` with FKs and unique on `(plan_id, service_item_id)`

Both are independent of `hmo_service_prices`.

---

## Seeder: `ServiceItemCostSeeder`

```
1. Resolve self-pay plan:
   $selfPay = HmoPlan::where('is_insurance', false)->orderBy('id')->first()
   If none exists → create one: ['name' => 'Self Pay', 'is_insurance' => false]

2. For each ServiceItem (chunked, 100 at a time):
   a. Load serviceable with ->load('serviceable')
   b. $price = $item->serviceable?->price ?? 0
   c. ServiceItemCost::firstOrCreate(
        ['service_item_id' => $item->id, 'plan_id' => $selfPay->id],
        ['price' => $price, 'co_pay' => 100, 'capitated' => false]
      )

3. Register in DatabaseSeeder::run()
```

---

## Controller: `PlanServiceController`

Location: `app/Http/Controllers/PlanServiceController.php`

```
index(Request $request)
  → loads all HmoPlans, resolves selected plan (query param ?plan_id=)
  → loads ServiceItems grouped by category with their cost for the selected plan
  → returns view('config.plan-services', compact(...))

update(Request $request, ServiceItemCost $cost)
  → validates: price/follow_up/theatre/anaesthesia/surgeon/other ≥ 0 decimal,
               co_pay 0–100 integer, capitated boolean
  → $cost->update($validated)
  → returns JSON {success: true} for inline AJAX or redirect

bulkIncrement(Request $request)
  → validates: plan_id, category (enum), percent (numeric, min 0)
  → ServiceItemCost::whereHas('serviceItem', fn($q) => $q->where('category', $category))
       ->where('plan_id', $plan_id)
       ->each(fn($c) => $c->update(['price' => round($c->price * (1 + $percent/100), 2)]))
  → redirect back with success flash
```

### Routes (added inside existing `app.` prefix group in `web.php`)

```php
Route::prefix('config')->name('config.')->middleware('permission:read-billing')->group(function () {
    Route::get('plan-services', [PlanServiceController::class, 'index'])->name('plan-services.index');
    Route::put('plan-services/{cost}', [PlanServiceController::class, 'update'])->name('plan-services.update');
    Route::post('plan-services/bulk-increment', [PlanServiceController::class, 'bulkIncrement'])->name('plan-services.bulk-increment');
});
```

---

## Admin UI: `resources/views/config/plan-services.blade.php`

Layout: extends `layouts.app`

**Structure:**

```
┌─ Plan selector (dropdown, submits GET ?plan_id=X) ─────────────────┐
│                                                                      │
│  For each category group:                                            │
│  ┌─ Category header + Bulk % Increment form ──────────────────────┐ │
│  │  [% input] [Apply] → POST bulk-increment                        │ │
│  └────────────────────────────────────────────────────────────────┘ │
│  ┌─ Table ────────────────────────────────────────────────────────┐ │
│  │ Service | Price | Follow-up | Theatre | Anaes | Surgeon | Other│ │
│  │         | Co-Pay% | Capitated | [Save row]                     │ │
│  │  Each row is a mini-form → PUT plan-services/{cost}            │ │
│  └────────────────────────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────────────────────────┘
```

**Key implementation notes:**
- Plan selector is a `<select>` inside a `<form method="GET">` with `onchange="this.form.submit()"`
- Each table row is a `<form method="POST">` with `@method('PUT')` targeting `route('app.config.plan-services.update', $cost->id ?? 0)`
- If no `ServiceItemCost` exists for a row yet, the form creates one via the `update` endpoint using `firstOrCreate` semantics in the controller
- Bulk increment form posts `plan_id`, `category`, `percent` to `bulkIncrement`
- Validation errors shown via session flash below the relevant row
- No JavaScript required — pure Blade/form submissions (AJAX enhancement optional)

---

## Correctness Properties

1. **Uniqueness invariant**: No two `ServiceItemCost` rows share the same `(plan_id, service_item_id)` — enforced at DB level and via `firstOrCreate` in seeder/controller.
2. **Fallback completeness**: `ServiceItemCost::lookup()` always returns a usable object — never null — so billing code can safely call `->price` without null checks.
3. **Non-negative prices**: Controller validation ensures no negative values reach the DB.
4. **Co-pay range**: `co_pay` is always 0–100, enforced by validation.
5. **Cascade integrity**: Deleting a `ServiceItem` or `HmoPlan` removes all orphaned `ServiceItemCost` rows automatically.
6. **Additive safety**: No existing table is modified; `hmo_service_prices` and `HasHmoPricing` continue to work unchanged.
