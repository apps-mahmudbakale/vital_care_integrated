# Tasks: Hospital Branching

## Phase 1: Database Migrations

- [x] 1.1 Create migration for `branches` table (id, name, code unique, address, phone, email, is_active, hospital_number_prefix, timestamps)
- [x] 1.2 Create migration for `branch_user` pivot table (branch_id FK, user_id FK, composite PK)
- [x] 1.3 Create migration for `branch_settings` table (id, branch_id unique FK, nullable boolean/string columns mirroring SystemSettings fields)
- [x] 1.4 Create migration to add `branch_id` (nullable initially) to `patients` table with FK to branches
- [x] 1.5 Create migration to add `branch_id` (nullable initially) to `admissions` table with FK to branches
- [x] 1.6 Create migration to add `branch_id` (nullable initially) to `check_ins` table with FK to branches
- [x] 1.7 Create migration to add `branch_id` (nullable initially) to `appointments` table with FK to branches
- [x] 1.8 Create migration to add `branch_id` (nullable initially) to `lab_requests` table with FK to branches
- [x] 1.9 Create migration to add `branch_id` (nullable initially) to `radiology_requests` table with FK to branches
- [x] 1.10 Create migration to add `branch_id` (nullable initially) to `drug_requests` table with FK to branches
- [x] 1.11 Create migration to add `branch_id` (nullable initially) to `consumable_requests` table with FK to branches
- [x] 1.12 Create migration to add `branch_id` (nullable initially) to `dialysis_sessions` table with FK to branches
- [x] 1.13 Create migration to add `branch_id` (nullable initially) to `procedure_orders` table with FK to branches
- [x] 1.14 Create migration to add `branch_id` (nullable initially) to `antenatal_enrollments` table with FK to branches
- [x] 1.15 Create migration to add `branch_id` (nullable initially) to `billings` table with FK to branches
- [x] 1.16 Create seeder that inserts a default "Main" branch and backfills all existing branch-aware records with its id
- [x] 1.17 Create migration to make `branch_id` NOT NULL on all branch-aware tables (runs after seeder)

## Phase 2: Core Models and Traits

- [x] 2.1 Create `app/Models/Branch.php` with fillable fields, `active()` scope, `users()` belongsToMany, `settings()` hasOne, and `branchAwareRecordsExist()` helper
- [x] 2.2 Create `app/Models/BranchSettings.php` with fillable nullable fields and `branch()` belongsTo
- [x] 2.3 Create `app/Models/Scopes/BranchScope.php` implementing `Scope` — adds `WHERE branch_id = session('active_branch_id')`, bypassed for super-admin role
- [x] 2.4 Create `app/Traits/BranchAware.php` — boots BranchScope, sets `branch_id` on `creating` event from session, declares `branch()` belongsTo, guards `branch_id` from updates in `updating` event
- [x] 2.5 Add `BranchAware` trait to `Patient` model and add `branch_id` to `$fillable`
- [x] 2.6 Add `BranchAware` trait to `Admission` model and add `branch_id` to `$fillable`
- [x] 2.7 Add `BranchAware` trait to `CheckIn` model and add `branch_id` to `$fillable`
- [x] 2.8 Add `BranchAware` trait to `Appointment` model and add `branch_id` to `$fillable`
- [x] 2.9 Add `BranchAware` trait to `LabRequest` model and add `branch_id` to `$fillable`
- [x] 2.10 Add `BranchAware` trait to `RadiologyRequest` model and add `branch_id` to `$fillable`
- [x] 2.11 Add `BranchAware` trait to `DrugRequest` model and add `branch_id` to `$fillable`
- [x] 2.12 Add `BranchAware` trait to `ConsumableRequest` model and add `branch_id` to `$fillable`
- [x] 2.13 Add `BranchAware` trait to `DialysisSession` model and add `branch_id` to `$fillable`
- [x] 2.14 Add `BranchAware` trait to `ProcedureOrder` model and add `branch_id` to `$fillable`
- [x] 2.15 Add `BranchAware` trait to `AntenatalEnrollment` model and add `branch_id` to `$fillable`
- [x] 2.16 Add `BranchAware` trait to `Billing` model and add `branch_id` to `$fillable`
- [x] 2.17 Add `branches()` belongsToMany relationship to `User` model

## Phase 3: Middleware and Session Management

- [x] 3.1 Create `app/Http/Middleware/EnsureActiveBranch.php` — handles 0-branch (403), 1-branch (auto-set session), multi-branch without session (redirect to select-branch), valid session (continue)
- [x] 3.2 Register `EnsureActiveBranch` middleware alias in `app/Http/Kernel.php` (or bootstrap/app.php for Laravel 11+)
- [x] 3.3 Apply `EnsureActiveBranch` middleware to the main `app.` route group in `routes/web.php`

## Phase 4: Branch Selection and Switching

- [x] 4.1 Create `app/Http/Controllers/BranchSelectorController.php` with `show()` (GET) and `store()` (POST) — validates branch is in user's assignments, sets `active_branch_id` in session, redirects to dashboard
- [x] 4.2 Create view `resources/views/branch-selector/index.blade.php` — lists user's assigned branches as selectable cards
- [x] 4.3 Add routes for branch selector: `GET /app/select-branch` and `POST /app/select-branch` (exempt from `EnsureActiveBranch` but still under `auth`)

## Phase 5: Branch CRUD (Settings Panel)

- [x] 5.1 Create `app/Http/Controllers/BranchController.php` with full CRUD — index, create, store, edit, update, destroy; restrict to `super-admin` role; destroy checks for existing records before deleting
- [x] 5.2 Create `app/Livewire/Settings/BranchManager.php` Livewire component for listing and inline-editing branches
- [x] 5.3 Create views: `resources/views/settings/branches/index.blade.php`, `create.blade.php`, `edit.blade.php`
- [x] 5.4 Add branch resource routes under the settings group in `routes/web.php`: `Route::resource('branches', BranchController::class)` with `super-admin` middleware
- [x] 5.5 Add branch management link to the settings navigation sidebar

## Phase 6: User–Branch Assignment UI

- [x] 6.1 Add branch assignment section to `UserController::edit()` and `update()` — sync `branch_user` pivot from submitted branch ids
- [x] 6.2 Update `resources/views/users/edit.blade.php` to include a multi-select or checkbox list of branches
- [x] 6.3 Update `resources/views/users/show.blade.php` to display the user's assigned branches

## Phase 7: Branch Settings

- [x] 7.1 Create `app/Services/BranchSettingsService.php` with `resolve(int $branchId): object` — merges BranchSettings over SystemSettings, returning an object with the same interface as SystemSettings
- [x] 7.2 Create `app/Http/Controllers/BranchSettingsController.php` with `edit()` and `update()` — restricted to `manage-branch` permission; persists only submitted non-null fields
- [x] 7.3 Create view `resources/views/settings/branch-settings/edit.blade.php` with form fields matching BranchSettings columns
- [x] 7.4 Add route `GET/PUT /app/settings/branches/{branch}/settings` in `routes/web.php`
- [x] 7.5 Replace direct `app(SystemSettings::class)` calls in views and controllers that render branch-scoped pages with `BranchSettingsService::resolve(session('active_branch_id'))`

## Phase 8: Hospital Number Generation

- [x] 8.1 Update `PatientController::store()` to resolve the active branch, use `branch->hospital_number_prefix ?? SystemSettings->hospital_number_prefix` as the prefix, and generate a globally unique `hospital_no` using a padded counter across all branches (using `withoutGlobalScope`)
- [x] 8.2 Add a unique index on `patients.hospital_no` if not already present

## Phase 9: Navbar Branch Switcher

- [x] 9.1 Create `app/Livewire/BranchSwitcher.php` Livewire component — renders active branch name, lists user's assigned branches in a dropdown, posts to `BranchSelectorController` on selection
- [x] 9.2 Create view `resources/views/livewire/branch-switcher.blade.php`
- [x] 9.3 Embed `<livewire:branch-switcher />` in the main navbar layout partial

## Phase 10: Super Admin Cross-Branch Access

- [x] 10.1 Verify `BranchScope` correctly detects `super-admin` role and skips the scope (covered by trait, but add explicit test)
- [x] 10.2 Add branch filter dropdown to `PatientsList` Livewire component (super-admin only) — passes selected `branch_id` to query using `withoutGlobalScope` + manual where clause
- [x] 10.3 Add branch filter to report views (`ReportController` index/general/billing) — super-admin can filter by branch or view all
- [x] 10.4 Ensure all report export queries include `branch_id` and `branch_name` columns

## Phase 11: Dashboard Metrics

- [x] 11.1 Update `DashboardController::index()` to pass active branch metrics (today's check-ins, active admissions, pending lab requests, pending billing) — these are automatically scoped via BranchScope for regular users
- [x] 11.2 For super-admin dashboard, add branch aggregation option or per-branch summary cards

## Phase 12: Tests

- [ ] 12.1 Feature test: `EnsureActiveBranch` middleware — 0-branch user gets 403, 1-branch user auto-activates, multi-branch without session redirects, valid session passes through
- [ ] 12.2 Feature test: `BranchSelectorController` — valid selection sets session, unassigned branch returns 403, session updated on switch
- [ ] 12.3 Feature test: `BranchController` — CRUD happy paths, duplicate code rejected, delete blocked when records exist
- [ ] 12.4 Unit test: `BranchSettingsService::resolve` — full override, partial override (null fields fall back), no record returns SystemSettings
- [ ] 12.5 Feature test: `PatientController::store` — hospital_no uses branch prefix, falls back to system prefix when null, hospital_no is unique
- [ ] 12.6 Unit test: `BranchAware` trait — branch_id auto-set on create, branch_id unchanged after update attempt
- [ ] 12.7 Unit test: `BranchScope` — applied for regular user, bypassed for super-admin
- [ ] 12.8 Property test (P1): For any set of records across 2+ branches, querying as a regular user returns only active-branch records — **Feature: hospital-branching, Property 1**
- [ ] 12.9 Property test (P2): For any branch-aware model, creating a record auto-stamps active branch_id — **Feature: hospital-branching, Property 2**
- [ ] 12.10 Property test (P3): Duplicate branch code is always rejected — **Feature: hospital-branching, Property 3**
- [ ] 12.11 Property test (P5/P6): Hospital number prefix logic (branch prefix and fallback) — **Feature: hospital-branching, Properties 5, 6**
- [ ] 12.12 Property test (P7): Hospital numbers are globally unique across branches — **Feature: hospital-branching, Property 7**
- [ ] 12.13 Property test (P8): Super-admin queries return records from all branches — **Feature: hospital-branching, Property 8**
- [ ] 12.14 Property test (P15/P16): BranchSettings fallback and partial update — **Feature: hospital-branching, Properties 15, 16**
- [ ] 12.15 Property test (P17): branch_id immutable after creation — **Feature: hospital-branching, Property 17**
- [ ] 12.16 Property test (P18): Branch deletion blocked when records exist — **Feature: hospital-branching, Property 18**
