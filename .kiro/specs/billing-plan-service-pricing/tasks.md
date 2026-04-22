# Implementation Plan: Billing Plan & Service Pricing

## Overview

Additive implementation of `service_items` and `service_item_costs` tables, associated models, seeder, controller, and admin Blade UI. Existing `hmo_service_prices` table and `HasHmoPricing` trait are left untouched.

## Tasks

- [x] 1. Create database migrations
  - [x] 1.1 Create migration for `service_items` table
    - `id`, `description`, `category` (enum), `serviceable_type`, `serviceable_id`, timestamps
    - Add unique constraint on `(serviceable_type, serviceable_id)`
    - _Requirements: 1.1, 1.2, 1.10, 6.1_

  - [x] 1.2 Create migration for `service_item_costs` table
    - All price decimal columns with defaults, `co_pay` tinyint default 100, `capitated` boolean default 0
    - FK `service_item_id` → `service_items(id)` ON DELETE CASCADE
    - FK `plan_id` → `hmo_plans(id)` ON DELETE CASCADE
    - Unique constraint on `(plan_id, service_item_id)`
    - _Requirements: 2.1, 2.2, 6.2, 6.3, 6.4, 6.5_

- [x] 2. Create `ServiceItem` and `ServiceItemCost` models
  - [x] 2.1 Create `App\Models\ServiceItem`
    - `$fillable`: `description`, `category`, `serviceable_type`, `serviceable_id`
    - `serviceable(): MorphTo` polymorphic relationship
    - `costs(): HasMany` → `ServiceItemCost`
    - `planCosts(): HasMany` → alias for eager-loading
    - `priceForPlan(HmoPlan|int $plan): ?ServiceItemCost` helper delegating to `ServiceItemCost::lookup()`
    - _Requirements: 1.3, 2.6, 2.7_

  - [x] 2.2 Create `App\Models\ServiceItemCost`
    - `$fillable` for all price/co_pay/capitated columns
    - `$casts`: `capitated` → boolean, all decimal columns → `decimal:2`
    - `serviceItem(): BelongsTo` relationship
    - `plan(): BelongsTo` → `HmoPlan` via `plan_id`
    - `static lookup(ServiceItem $item, HmoPlan|int $plan): self` with three-step fallback chain (exact plan → self-pay plan → new unsaved instance with serviceable price)
    - _Requirements: 2.4, 2.5, 3.2, 3.3, 3.4, 3.5_

  - [x] 2.3 Write property test for `ServiceItemCost::lookup()` fallback chain
    - **Property 2: Fallback completeness** — `lookup()` never returns null; always returns a usable object with a `price` attribute
    - **Validates: Requirements 3.2, 3.3, 3.4**

- [x] 3. Add `serviceItem()` morphOne to billable models
  - [x] 3.1 Add `serviceItem(): MorphOne` to `Drug` model
    - _Requirements: 1.4_
  - [x] 3.2 Add `serviceItem(): MorphOne` to `LabTest` model
    - _Requirements: 1.5_
  - [x] 3.3 Add `serviceItem(): MorphOne` to `RadiologyTest` model
    - _Requirements: 1.6_
  - [x] 3.4 Add `serviceItem(): MorphOne` to `Procedure` model
    - _Requirements: 1.7_
  - [x] 3.5 Add `serviceItem(): MorphOne` to `Consumable` model
    - _Requirements: 1.8_
  - [x] 3.6 Add `serviceItem(): MorphOne` to `Bed` model
    - _Requirements: 1.9_

- [x] 4. Add relationships to `HmoPlan` and `activePlan()` to `Patient`
  - [x] 4.1 Add `serviceItemCosts(): HasMany` and `serviceItems(): BelongsToMany` (via `service_item_costs` pivot with all price columns) to `HmoPlan`
    - _Requirements: 2.6_
  - [x] 4.2 Add `activePlan(): HmoPlan` to `Patient`
    - Returns `$this->hmoPlan` if `hmo_plan_id` is set, otherwise `HmoPlan::where('is_insurance', false)->orderBy('id')->first()`
    - _Requirements: 3.1_

- [x] 5. Create `ServiceItemCostSeeder`
  - [x] 5.1 Implement `ServiceItemCostSeeder`
    - Resolve or create self-pay plan (`HmoPlan::where('is_insurance', false)->orderBy('id')->first()`)
    - Chunk through all `ServiceItem` records (100 at a time), load `serviceable`, call `firstOrCreate` with `price` from `serviceable->price ?? 0`, `co_pay` = 100, `capitated` = false
    - Register in `DatabaseSeeder::run()`
    - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_

- [x] 6. Checkpoint — Ensure all tests pass
  - Run `php artisan test` and verify migrations, models, and seeder work correctly. Ask the user if questions arise.

- [x] 7. Create `PlanServiceController`
  - [x] 7.1 Implement `index(Request $request)` action
    - Load all `HmoPlan` records; resolve selected plan from `?plan_id=` query param (default to self-pay)
    - Load `ServiceItem` records grouped by category, eager-loading the cost for the selected plan
    - Return `view('config.plan-services', compact(...))`
    - _Requirements: 5.1, 5.2_

  - [x] 7.2 Implement `update(Request $request, ServiceItemCost $cost)` action
    - Validate: `price`, `follow_up`, `theatre`, `anaesthesia`, `surgeon`, `other` ≥ 0 decimal; `co_pay` integer 0–100; `capitated` boolean
    - Use `firstOrCreate` semantics if cost is new (no existing DB record)
    - Return JSON `{success: true}` or redirect back
    - _Requirements: 5.3, 5.4, 5.5_

  - [x] 7.3 Implement `bulkIncrement(Request $request)` action
    - Validate: `plan_id`, `category` (enum values), `percent` (numeric, min 0)
    - Query `ServiceItemCost` where `serviceItem.category = $category` and `plan_id = $plan_id`
    - Update each row: `price = round(price * (1 + percent/100), 2)`
    - Redirect back with success flash
    - _Requirements: 5.6, 5.7_

  - [ ]* 7.4 Write unit tests for `PlanServiceController` validation
    - Test that negative prices are rejected (Property 3: Non-negative prices)
    - Test that `co_pay` outside 0–100 is rejected (Property 4: Co-pay range)
    - **Property 3: Non-negative prices** — **Validates: Requirements 5.4**
    - **Property 4: Co-pay range** — **Validates: Requirements 5.4**

- [x] 8. Register routes in `web.php`
  - Inside the existing `app.` prefix group, add a `config` prefix sub-group with `permission:read-billing` middleware
  - Register `GET config/plan-services` → `index`, `PUT config/plan-services/{cost}` → `update`, `POST config/plan-services/bulk-increment` → `bulkIncrement`
  - _Requirements: 5.8_

- [x] 9. Create admin Blade view `resources/views/config/plan-services.blade.php`
  - [x] 9.1 Implement plan selector and page scaffold
    - Extend `layouts.app`
    - `<select>` inside a `<form method="GET">` with `onchange="this.form.submit()"` for plan switching
    - _Requirements: 5.1, 5.2_

  - [x] 9.2 Implement per-category table with inline edit forms
    - Loop categories; render category header + bulk increment form (POST `bulk-increment` with `plan_id`, `category`, `percent`)
    - Each service row is a `<form method="POST">` with `@method('PUT')` targeting `route('app.config.plan-services.update', $cost->id ?? 0)`
    - Inputs for `price`, `follow_up`, `theatre`, `anaesthesia`, `surgeon`, `other`, `co_pay`, `capitated`
    - Show session validation errors below relevant rows
    - _Requirements: 5.1, 5.3, 5.4, 5.5, 5.6, 5.7_

- [x] 10. Add sidebar navigation link
  - Add a sidebar link for "Plan Services" under the Settings/Config section, gated by `@can('read-billing')` (or equivalent permission check used in the project)
  - Link to `route('app.config.plan-services.index')`
  - _Requirements: 5.8_

- [x] 11. Final checkpoint — Ensure all tests pass
  - Run `php artisan test` and verify the full feature end-to-end. Ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for a faster MVP
- Each task references specific requirements for traceability
- The `hmo_service_prices` table and `HasHmoPricing` trait are never touched — this is purely additive
- Property tests validate universal correctness properties; unit tests validate specific examples and edge cases
