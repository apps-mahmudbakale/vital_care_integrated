# Design Document: Hospital Branching

## Overview

This feature adds multi-branch support to the hospital EMR. A single Laravel application instance
serves multiple physical hospital locations (branches). Every clinical and operational record is
scoped to a branch. Users are assigned to one or more branches and operate within a single
"active branch" per session. Super-admins retain cross-branch visibility.

The implementation follows a layered approach:
1. **Database layer** — `branch_id` foreign key on all branch-aware tables
2. **Model layer** — `BranchAware` trait applies a global scope and auto-fills `branch_id`
3. **Session layer** — `active_branch_id` stored in the Laravel session
4. **Middleware layer** — `EnsureActiveBranch` enforces branch selection before any app access
5. **UI layer** — branch selector page, navbar switcher, branch settings panel

---

## Architecture

```mermaid
flowchart TD
    A[User Login] --> B{How many branches assigned?}
    B -- "0" --> C[403 / No Branch Error Page]
    B -- "1" --> D[Auto-set active_branch_id in session]
    B -- "2+" --> E[Redirect to /app/select-branch]
    E --> F[User selects branch]
    F --> D
    D --> G[Dashboard]

    G --> H[Any branch-scoped request]
    H --> I[EnsureActiveBranch middleware]
    I -- "session has active_branch_id" --> J[BranchScope applied to all queries]
    I -- "no active_branch_id" --> E

    J --> K[Query returns only Active_Branch records]
```

```mermaid
flowchart LR
    subgraph "Super Admin"
        SA[Super Admin request] --> SB[BranchScope bypassed]
        SB --> SC[All records visible]
        SC --> SD[Optional branch filter in UI]
    end

    subgraph "Regular User"
        UA[User request] --> UB[BranchScope active]
        UB --> UC[WHERE branch_id = active_branch_id]
        UC --> UD[Filtered results]
    end
```

---

## Components and Interfaces

### 1. Branch Model — `app/Models/Branch.php`

Eloquent model for the `branches` table. No global scope on this model itself.

```php
// Key methods
Branch::active()          // scope: is_active = true
Branch::users()           // belongsToMany User via branch_user
Branch::settings()        // hasOne BranchSettings
```

### 2. BranchScope — `app/Models/Scopes/BranchScope.php`

A Laravel global scope that adds `WHERE branch_id = ?` to all queries on branch-aware models.
Bypassed when:
- The authenticated user has the `super-admin` role
- The query explicitly calls `->withoutGlobalScope(BranchScope::class)`

```php
// Interface
class BranchScope implements Scope {
    public function apply(Builder $builder, Model $model): void
}
```

### 3. BranchAware Trait — `app/Traits/BranchAware.php`

Applied to all branch-aware Eloquent models. Responsibilities:
- Boots `BranchScope` as a global scope
- Listens to the `creating` model event and sets `branch_id` from `session('active_branch_id')`
- Declares the `branch()` belongsTo relationship

```php
// Applied to: Patient, Admission, CheckIn, Appointment, LabRequest,
//             RadiologyRequest, DrugRequest, ConsumableRequest,
//             DialysisSession, ProcedureOrder, AntenatalEnrollment, Billing
```

### 4. EnsureActiveBranch Middleware — `app/Http/Middleware/EnsureActiveBranch.php`

Runs on every `auth`-protected route. Logic:
1. If user has no branch assignments → abort 403 with descriptive message
2. If user has exactly one branch → auto-set session and continue
3. If session has `active_branch_id` that belongs to user → continue
4. Otherwise → redirect to `app.select-branch`

### 5. BranchController — `app/Http/Controllers/BranchController.php`

CRUD for branches under `app.settings.branches`. Requires `super-admin` role.

```
GET    /app/settings/branches           index
GET    /app/settings/branches/create    create
POST   /app/settings/branches           store
GET    /app/settings/branches/{id}/edit edit
PUT    /app/settings/branches/{id}      update
DELETE /app/settings/branches/{id}      destroy
```

Destroy is blocked if any branch-aware records reference the branch.

### 6. BranchSelectorController — `app/Http/Controllers/BranchSelectorController.php`

```
GET  /app/select-branch   show selector page
POST /app/select-branch   set active branch in session → redirect dashboard
```

Validates that the chosen branch is in the user's assignments. Returns 403 otherwise.

### 7. BranchSettings Model — `app/Models/BranchSettings.php`

Stores per-branch overrides for settings that mirror `SystemSettings`. Uses a flat nullable-column
table rather than a key-value store, matching the existing `spatie/laravel-settings` pattern.

### 8. BranchSettingsService — `app/Services/BranchSettingsService.php`

Resolves the effective settings for the active branch:

```php
// Returns merged settings: BranchSettings overrides SystemSettings for non-null fields
BranchSettingsService::resolve(int $branchId): object
```

### 9. NavbarBranchSwitcher — Livewire component `app/Livewire/BranchSwitcher.php`

Displays the active branch name in the navbar. Renders a dropdown of the user's assigned branches.
On selection, posts to `BranchSelectorController` to update the session.

### 10. BranchManager Livewire — `app/Livewire/Settings/BranchManager.php`

Settings panel component for listing, creating, and editing branches (super-admin only).

---

## Data Models

### New Table: `branches`

```sql
CREATE TABLE branches (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                    VARCHAR(255) NOT NULL,
    code                    VARCHAR(50)  NOT NULL UNIQUE,
    address                 TEXT         NULL,
    phone                   VARCHAR(50)  NULL,
    email                   VARCHAR(255) NULL,
    is_active               BOOLEAN      NOT NULL DEFAULT TRUE,
    hospital_number_prefix  VARCHAR(20)  NULL,
    created_at              TIMESTAMP    NULL,
    updated_at              TIMESTAMP    NULL
);
```

### New Table: `branch_user` (pivot)

```sql
CREATE TABLE branch_user (
    branch_id   BIGINT UNSIGNED NOT NULL,
    user_id     BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (branch_id, user_id),
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
);
```

### New Table: `branch_settings`

```sql
CREATE TABLE branch_settings (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    branch_id           BIGINT UNSIGNED NOT NULL UNIQUE,
    show_laboratory     BOOLEAN NULL,
    show_pharmacy       BOOLEAN NULL,
    show_radiology      BOOLEAN NULL,
    show_billing        BOOLEAN NULL,
    show_admission      BOOLEAN NULL,
    show_appointments   BOOLEAN NULL,
    clinic_type         VARCHAR(50) NULL,
    auto_checkin        BOOLEAN NULL,
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
);
```

### Altered Tables — add `branch_id`

The following tables each receive a new column:

```sql
ALTER TABLE patients              ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE admissions            ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE check_ins             ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE appointments          ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE lab_requests          ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE radiology_requests    ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE drug_requests         ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE consumable_requests   ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE dialysis_sessions     ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE procedure_orders      ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE antenatal_enrollments ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
ALTER TABLE billings              ADD COLUMN branch_id BIGINT UNSIGNED NOT NULL AFTER id;
```

Each column has a foreign key referencing `branches(id)` with `RESTRICT` on delete (to satisfy
Requirement 9.4 — prevent branch deletion when records exist).

> **Migration strategy for existing data**: A seeder/migration step will create a default "Main"
> branch and backfill all existing records with its `id` before the NOT NULL constraint is applied.

### Hospital Number Generation

Updated logic in `PatientController::store()`:

```php
$prefix = $activeBranch->hospital_number_prefix
    ?? app(SystemSettings::class)->hospital_number_prefix;

$count  = Patient::withoutGlobalScope(BranchScope::class)->count() + 1;
$hospital_no = $prefix . '-' . str_pad($count, 6, '0', STR_PAD_LEFT);
// Uniqueness guaranteed by unique index on patients.hospital_no
```

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*


### Property 1: Branch scope filters by active branch

*For any* authenticated non-super-admin user with an active branch, every query on a branch-aware
model (Patient, Admission, CheckIn, Appointment, LabRequest, RadiologyRequest, DrugRequest,
ConsumableRequest, DialysisSession, ProcedureOrder, AntenatalEnrollment, Billing) should return
only records where `branch_id` equals the session's `active_branch_id`.

**Validates: Requirements 3.6, 4.3, 4.6, 8.1**

---

### Property 2: Branch-aware record creation stamps active branch

*For any* branch-aware model and any authenticated user with an active branch, creating a new
record without explicitly supplying `branch_id` should result in the record's `branch_id` equaling
the session's `active_branch_id`.

**Validates: Requirements 4.1, 4.2, 9.2**

---

### Property 3: Branch code uniqueness enforced

*For any* two branch creation attempts using the same `code` value, the second attempt should be
rejected with a validation error identifying the `code` field.

**Validates: Requirements 1.3**

---

### Property 4: Hospital number prefix uniqueness enforced

*For any* two branch creation attempts using the same `hospital_number_prefix`, the second attempt
should be rejected with a validation error.

**Validates: Requirements 6.2**

---

### Property 5: Hospital number uses branch prefix

*For any* patient created under a branch that has a non-null `hospital_number_prefix`, the
generated `hospital_no` should begin with that prefix.

**Validates: Requirements 6.1**

---

### Property 6: Hospital number fallback to system prefix

*For any* patient created under a branch with a null `hospital_number_prefix`, the generated
`hospital_no` should begin with the `hospital_number_prefix` from `SystemSettings`.

**Validates: Requirements 6.4**

---

### Property 7: Hospital numbers are globally unique

*For any* two patients across any combination of branches, their `hospital_no` values must be
distinct.

**Validates: Requirements 6.3**

---

### Property 8: Super admin bypasses branch scope

*For any* query executed in a super-admin session, records from all branches should be returned
(no `WHERE branch_id = ?` clause applied).

**Validates: Requirements 5.1**

---

### Property 9: Super admin branch filter returns correct records

*For any* branch filter value selected by a super-admin, the resulting query should return only
records where `branch_id` equals the selected branch.

**Validates: Requirements 5.3**

---

### Property 10: Unassigned branch selection returns 403

*For any* user attempting to set an `active_branch_id` to a branch not in their `branch_user`
assignments, the system should return a 403 response.

**Validates: Requirements 3.3**

---

### Property 11: User with no branch assignments is denied access

*For any* user with zero branch assignments, any request to a branch-scoped route should be
rejected (403 or redirect to error page).

**Validates: Requirements 2.4**

---

### Property 12: Single-branch user auto-activates branch

*For any* user assigned to exactly one branch, after login the session should contain
`active_branch_id` equal to that branch's id without requiring manual selection.

**Validates: Requirements 2.5**

---

### Property 13: Multi-branch user redirected to selector

*For any* user assigned to two or more branches who has no `active_branch_id` in session,
accessing any branch-scoped route should redirect to the branch selector page.

**Validates: Requirements 3.1**

---

### Property 14: Branch assignment round-trip

*For any* user and branch, assigning the user to the branch and then removing the assignment
should result in no pivot record existing in `branch_user`.

**Validates: Requirements 2.2, 2.3**

---

### Property 15: BranchSettings fallback to SystemSettings

*For any* branch, the resolved effective settings should use the branch's non-null values and fall
back to `SystemSettings` values for any field that is null in `BranchSettings` (or when no
`BranchSettings` record exists).

**Validates: Requirements 7.2, 7.4**

---

### Property 16: BranchSettings partial update preserves nulls

*For any* BranchSettings update that only specifies a subset of fields, the unspecified fields
should remain null in the database (not overwritten with system defaults).

**Validates: Requirements 7.3**

---

### Property 17: branch_id immutable after creation

*For any* branch-aware record, any attempt to update its `branch_id` after creation should be
silently ignored or explicitly rejected, leaving the original `branch_id` unchanged.

**Validates: Requirements 9.3**

---

### Property 18: Branch deletion blocked when records exist

*For any* branch that has at least one associated branch-aware record, a delete request should
fail and return a descriptive error message.

**Validates: Requirements 9.4**

---

### Property 19: Deactivated branch blocks new record creation

*For any* branch where `is_active = false`, attempting to create a branch-aware record under that
branch should be rejected.

**Validates: Requirements 1.4**

---

### Property 20: Report exports include branch_id column

*For any* report export generated by a super-admin, the output data should include a `branch_id`
column for every row.

**Validates: Requirements 5.4**

---

## Error Handling

| Scenario | Handling |
|---|---|
| User has no branch assignments | Middleware aborts with 403 and descriptive message |
| User selects branch not in their assignments | `BranchSelectorController` returns 403 |
| `active_branch_id` missing from session | Middleware redirects to `/app/select-branch` |
| Creating record under inactive branch | Validation exception before model creation |
| Duplicate branch `code` | Laravel validation `unique:branches,code` |
| Duplicate `hospital_number_prefix` | Laravel validation `unique:branches,hospital_number_prefix` |
| Branch delete with existing records | `BranchController::destroy` catches FK constraint, returns error with branch name |
| `branch_id` update attempt | `BranchAware` trait ignores `branch_id` in `updating` event if already set |
| No `BranchSettings` record | `BranchSettingsService` returns `SystemSettings` values directly |
| Branch prefix null during patient creation | Falls back to `SystemSettings::hospital_number_prefix` |

---

## Testing Strategy

### Dual Testing Approach

Both unit/feature tests and property-based tests are required. They are complementary:
- Unit/feature tests cover specific examples, integration points, and error conditions
- Property-based tests verify universal invariants across randomized inputs

### Unit / Feature Tests

Focus areas:
- `EnsureActiveBranch` middleware: 0-branch, 1-branch, multi-branch, missing session scenarios
- `BranchSelectorController`: valid selection, unassigned branch (403), session update
- `BranchController`: CRUD happy paths, duplicate code validation, delete-with-records error
- `BranchSettingsService`: full override, partial override, no record fallback
- `PatientController::store`: prefix from branch, prefix fallback to system, uniqueness
- `BranchScope`: applied for regular user, bypassed for super-admin
- `BranchAware` trait: `branch_id` auto-set on create, immutability on update

### Property-Based Tests

Library: **[Pest PHP](https://pestphp.com/) with [pest-plugin-faker](https://github.com/pestphp/pest-plugin-faker)** for data generation, or a dedicated PBT library such as **[php-quickcheck](https://github.com/steos/php-quickcheck)** if available. Minimum **100 iterations** per property test.

Each property test must be tagged with a comment in the format:
`// Feature: hospital-branching, Property {N}: {property_text}`

| Property | Test Description |
|---|---|
| P1 | Generate N random branch-aware records across 2+ branches; query as user with branch A; assert all results have branch_id = A |
| P2 | Generate random model data; create record as user with active branch B; assert record.branch_id = B |
| P3 | Generate random branch codes; attempt to insert duplicate; assert validation error on `code` |
| P4 | Generate random prefixes; attempt duplicate prefix; assert validation error |
| P5 | Generate random branches with prefix; create patient; assert hospital_no starts with prefix |
| P6 | Generate branch with null prefix; create patient; assert hospital_no starts with SystemSettings prefix |
| P7 | Generate N patients across branches; assert all hospital_no values are distinct |
| P8 | Generate records across branches; query as super-admin; assert all records returned |
| P9 | Generate records across branches; super-admin filters by branch X; assert all results have branch_id = X |
| P10 | Generate random branch not in user's assignments; attempt to set as active; assert 403 |
| P11 | Generate user with no assignments; attempt branch-scoped route; assert denied |
| P12 | Generate user with exactly one branch; simulate login; assert session active_branch_id = that branch |
| P13 | Generate user with 2+ branches, no session; access scoped route; assert redirect to select-branch |
| P14 | Assign user to branch; remove assignment; assert no pivot record |
| P15 | Generate BranchSettings with random null fields; resolve; assert null fields use SystemSettings values |
| P16 | Update BranchSettings with partial data; assert unspecified fields remain null |
| P17 | Create branch-aware record; attempt to update branch_id; assert branch_id unchanged |
| P18 | Create branch with records; attempt delete; assert error returned |
| P19 | Deactivate branch; attempt to create record under it; assert rejection |
| P20 | Generate report export as super-admin; assert branch_id column present in every row |
