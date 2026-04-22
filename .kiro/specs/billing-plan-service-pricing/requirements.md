# Requirements Document

## Introduction

This feature introduces a unified billing plan + service pricing system for the Laravel EMR. Every billable service item (Drug, LabTest, RadiologyTest, Procedure, Consumable, Bed, and future types) is registered as a `ServiceItem`. Each `ServiceItem` can have a `ServiceItemCost` record per billing plan (`HmoPlan`), carrying the full price breakdown (base price, follow-up, theatre, anaesthesia, surgeon, other), a co-pay percentage, and a capitation flag.

The system replaces the existing flat `HmoServicePrice` (single price per plan/service) with a richer structure that supports procedure fee breakdowns, co-pay, and capitation — mirroring the Django `cynox_health` implementation. A self-pay plan acts as the default fallback when no HMO plan is assigned to a patient.

## Glossary

- **ServiceItem**: A polymorphic registry record that wraps any billable entity (Drug, LabTest, RadiologyTest, Procedure, Consumable, Bed, etc.) and assigns it a category.
- **ServiceItemCost**: A per-plan pricing record for a ServiceItem, containing price breakdown fields, co-pay %, and capitation flag.
- **HmoPlan**: An existing billing plan record (insurance or self-pay) that patients are enrolled in.
- **HmoGroup**: An existing insurer/group that owns one or more HmoPlans.
- **Patient**: An existing patient record that holds an optional `hmo_plan_id` reference.
- **Self-Pay Plan**: The default HmoPlan used when a patient has no HMO assignment; acts as the base price list.
- **Co-Pay**: The percentage of a service cost paid by the patient (0–100). The insurer covers the remainder.
- **Capitation**: A flag indicating the service is covered under a capitation arrangement (no per-item charge to the patient).
- **Category**: One of: `lab`, `pharmacy`, `radiology`, `procedures`, `consumables`, `bed`, `consultation`, `antenatal`, `dialysis`, `vaccination`.
- **Serviceable**: The polymorphic parent model (Drug, LabTest, etc.) that a ServiceItem points to.

---

## Requirements

### Requirement 1: ServiceItem Registry

**User Story:** As a system administrator, I want every billable service to be registered as a ServiceItem, so that pricing can be managed uniformly across all service types.

#### Acceptance Criteria

1. THE System SHALL maintain a `service_items` table with columns: `id`, `description`, `category` (enum), `serviceable_type`, `serviceable_id`, and timestamps.
2. THE `category` column SHALL only accept values from the set: `lab`, `pharmacy`, `radiology`, `procedures`, `consumables`, `bed`, `consultation`, `antenatal`, `dialysis`, `vaccination`.
3. THE ServiceItem model SHALL declare a polymorphic `morphTo` relationship named `serviceable`.
4. THE Drug model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
5. THE LabTest model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
6. THE RadiologyTest model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
7. THE Procedure model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
8. THE Consumable model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
9. THE Bed model SHALL expose a `morphOne(ServiceItem::class, 'serviceable')` relationship named `serviceItem`.
10. WHEN a `serviceable_type` and `serviceable_id` pair is inserted into `service_items`, THE System SHALL enforce uniqueness on that pair so no serviceable entity has more than one ServiceItem.

### Requirement 2: ServiceItemCost Per-Plan Pricing

**User Story:** As a billing administrator, I want to define a price breakdown per service per billing plan, so that different plans can have different rates, co-pay percentages, and capitation rules.

#### Acceptance Criteria

1. THE System SHALL maintain a `service_item_costs` table with columns: `id`, `service_item_id` (FK → `service_items`), `plan_id` (FK → `hmo_plans`), `price` decimal(10,2) default 0, `follow_up` decimal(10,2) default 0, `theatre` decimal(10,2) default 0, `anaesthesia` decimal(10,2) default 0, `surgeon` decimal(10,2) default 0, `other` decimal(10,2) default 0, `co_pay` tinyint default 100, `capitated` boolean default false, and timestamps.
2. THE `service_item_costs` table SHALL enforce a unique constraint on the combination of `plan_id` and `service_item_id`.
3. THE `co_pay` column SHALL store an integer value between 0 and 100 representing the patient's share as a percentage.
4. THE ServiceItemCost model SHALL declare a `belongsTo(ServiceItem::class)` relationship.
5. THE ServiceItemCost model SHALL declare a `belongsTo(HmoPlan::class, 'plan_id')` relationship.
6. THE ServiceItem model SHALL declare a `hasMany(ServiceItemCost::class)` relationship named `costs`.
7. THE ServiceItem model SHALL declare a `hasMany(ServiceItemCost::class)` relationship named `planCosts` for eager-loading plan-specific costs.

### Requirement 3: Billing Lookup Helper

**User Story:** As a developer, I want a reliable way to look up the effective price for a service given a patient's active plan, so that billing logic is centralised and consistent.

#### Acceptance Criteria

1. THE Patient model SHALL expose an `activePlan()` method that returns the patient's `HmoPlan` if `hmo_plan_id` is set, or the designated self-pay `HmoPlan` otherwise.
2. THE ServiceItemCost model SHALL expose a static `lookup(ServiceItem $item, HmoPlan $plan): ServiceItemCost` method that returns the cost record for the given item and plan.
3. WHEN no `ServiceItemCost` record exists for the given item and plan, THE `lookup()` method SHALL fall back to the self-pay plan's cost record.
4. WHEN no self-pay cost record exists either, THE `lookup()` method SHALL return a new unsaved `ServiceItemCost` instance populated with the serviceable model's base `price` field and default values for all other columns.
5. THE `lookup()` method SHALL accept either an `HmoPlan` instance or a plan ID integer as its second argument.

### Requirement 4: Default Self-Pay Seeder

**User Story:** As a system administrator, I want all existing service items to have a default self-pay pricing record, so that billing works immediately after the migration without manual data entry.

#### Acceptance Criteria

1. THE `ServiceItemCostSeeder` SHALL iterate over all `ServiceItem` records and create a `ServiceItemCost` for the self-pay plan if one does not already exist.
2. THE seeder SHALL set the `price` field from the serviceable model's own `price` attribute when available.
3. THE seeder SHALL set `co_pay` to 100 and `capitated` to false for all seeded records.
4. WHEN a `ServiceItemCost` record already exists for a given `[plan_id, service_item_id]` pair, THE seeder SHALL skip that record without raising an error (upsert or `firstOrCreate` semantics).
5. THE seeder SHALL be registered in `DatabaseSeeder` so it can be run via `php artisan db:seed`.

### Requirement 5: Admin Pricing UI

**User Story:** As a billing administrator, I want a web interface to view and edit service pricing per plan, so that I can manage rates without direct database access.

#### Acceptance Criteria

1. THE Admin UI SHALL display a filterable table of all ServiceItems grouped by category, showing the current price, follow-up, co-pay, and capitated values for the selected plan.
2. WHEN an administrator selects a different plan from a dropdown, THE Admin UI SHALL reload the pricing table for that plan without a full page refresh (or via standard form submission).
3. THE Admin UI SHALL allow inline editing of `price`, `follow_up`, `theatre`, `anaesthesia`, `surgeon`, `other`, `co_pay`, and `capitated` for each row.
4. WHEN an administrator submits an inline edit, THE System SHALL validate that `price`, `follow_up`, `theatre`, `anaesthesia`, `surgeon`, and `other` are non-negative decimals and that `co_pay` is an integer between 0 and 100.
5. IF validation fails for any field, THEN THE System SHALL return a descriptive validation error and leave the existing record unchanged.
6. THE Admin UI SHALL provide a bulk "% price increment" control per category that increases all `price` values in that category by the specified percentage for the selected plan.
7. WHEN a bulk increment is applied, THE System SHALL round the resulting prices to 2 decimal places.
8. THE Admin UI SHALL be accessible only to users with the `manage billing` permission.

### Requirement 6: Data Integrity and Migration Safety

**User Story:** As a developer, I want the new tables to coexist safely with the existing `hmo_service_prices` table, so that the rollout does not break existing billing functionality.

#### Acceptance Criteria

1. THE migration for `service_items` SHALL be independent of and not modify the existing `hmo_service_prices` table.
2. THE migration for `service_item_costs` SHALL reference `hmo_plans` via a foreign key with `onDelete('cascade')`.
3. THE migration for `service_item_costs` SHALL reference `service_items` via a foreign key with `onDelete('cascade')`.
4. WHEN a `ServiceItem` is deleted, THE System SHALL cascade-delete all associated `ServiceItemCost` records.
5. WHEN an `HmoPlan` is deleted, THE System SHALL cascade-delete all associated `ServiceItemCost` records.
