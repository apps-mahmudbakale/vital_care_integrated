# Implementation Plan: Standalone RIS

## Overview

Implement the Standalone Radiology Information System (RIS) module as a branch-toggled feature. The implementation proceeds from database layer upward: migrations → models → middleware → routes → controllers → Livewire → views → integration points (sidebar, branch settings, patient history).

## Tasks

- [x] 1. Database migrations
  - [x] 1.1 Create migration to add `ris_mode_enabled` boolean (default `false`) to `branch_settings` table after `auto_checkin`
    - _Requirements: 1.1_
  - [x] 1.2 Create migration for `ris_orders` table with all columns: `order_ref`, `branch_id`, `radiology_test_id`, `radiologist_profile_id` (nullable), `patient_id` (nullable), `created_by`, subject demographics (`subject_name`, `subject_dob`, `subject_sex`, `subject_phone`), `priority` enum, `status` enum, `referring_clinician`, `referring_facility`, `clinical_indication`, `study_instance_uid` (unique, nullable), timestamps, soft deletes
    - _Requirements: 2.1, 2.2, 2.4, 2.7, 5.3_
  - [x] 1.3 Create migration for `ris_reports` table with all columns: `ris_order_id` (cascade delete), `radiologist_profile_id`, `patient_id` (nullable), `submitted_by`, `approved_by` (nullable), `findings`, `is_approved`, `approved_at`, timestamps, soft deletes
    - _Requirements: 6.1, 7.1_
  - [x] 1.4 Create migration to add nullable `ris_report_id` foreign key (nullOnDelete) to `radiologist_earnings` table
    - _Requirements: 6.4_

- [x] 2. Models
  - [x] 2.1 Create `app/Models/RisOrder.php` with `BranchAware` + `SoftDeletes` traits, `$fillable`, `$casts` (`subject_dob` → `date`), all relationships (`test`, `radiologistProfile`, `patient`, `createdBy`, `report`), helper methods (`generateOrderRef`, `hasStudyUid`, `isAssigned`, `isReported`, `isCompleted`), and `creating` boot hook that calls `generateOrderRef()` with a retry loop to guarantee uniqueness
    - _Requirements: 2.2, 2.7, 10.1, 10.3_
  - [x] 2.2 Write property test for `order_ref` uniqueness (Property 3)
    - **Property 3: order_ref uniqueness**
    - **Validates: Requirements 2.2**
    - Generate 100 refs via `RisOrder::generateOrderRef()` and assert all are unique
  - [x] 2.3 Write property test for new orders defaulting to Pending status (Property 5)
    - **Property 5: New orders start as Pending**
    - **Validates: Requirements 2.7**
    - Create 100 orders via factory and assert each has `status === 'Pending'`
  - [x] 2.4 Create `app/Models/RisReport.php` with `SoftDeletes`, `$fillable`, `$casts` (`is_approved` → boolean, `approved_at` → datetime), all relationships (`order`, `radiologistProfile`, `patient`, `submittedBy`, `approvedBy`, `earning`)
    - _Requirements: 6.1, 7.1_
  - [x] 2.5 Update `app/Models/BranchSettings.php` — add `ris_mode_enabled` to `$fillable` and `$casts` (boolean)
    - _Requirements: 1.1_
  - [x] 2.6 Update `app/Models/RadiologistEarning.php` — add `ris_report_id` to `$fillable` and add `risReport` BelongsTo relationship
    - _Requirements: 6.4_

- [x] 3. Middleware and routing
  - [x] 3.1 Create `app/Http/Middleware/EnsureRisEnabled.php` — reads `active_branch_id` from session, loads `BranchSettings`, aborts 403 if `ris_mode_enabled` is falsy
    - _Requirements: 1.2, 1.3_
  - [x] 3.2 Write feature test for `EnsureRisEnabled` middleware (Property 1)
    - **Property 1: RIS route access matches ris_mode_enabled**
    - **Validates: Requirements 1.2, 1.3**
    - For a branch with flag true assert 2xx; for flag false assert 403 across multiple RIS routes
  - [x] 3.3 Register `EnsureRisEnabled` as alias `ris.enabled` in `bootstrap/app.php`
    - _Requirements: 1.2, 1.3_
  - [x] 3.4 Add the full RIS route group to `routes/web.php` inside the existing `auth` + `ensure-active-branch` middleware group, prefixed `/ris`, named `ris.`, with `ris.enabled` middleware — all 17 routes for `RisOrderController` and `RisReportController` as specified in the design
    - _Requirements: 1.2, 1.3_

- [x] 4. RisOrderController
  - [x] 4.1 Create `app/Http/Controllers/RisOrderController.php` with `index` (renders worklist view) and `create` / `store` methods; `store` validates subject demographics, radiology_test_id, priority, optional fields, and persists a new `RisOrder`; enforce RBAC (radiology-receptionist, radiologist, or admin)
    - _Requirements: 2.1, 2.3, 2.4, 2.5, 2.6, 11.1_
  - [x] 4.2 Write property test for walk-in order creation without patient (Property 2)
    - **Property 2: Walk-in order creation without patient**
    - **Validates: Requirements 2.1**
    - Post 100 random valid demographic combinations without `patient_id` and assert each persists all demographic fields unchanged
  - [x] 4.3 Write property test for priority constraint (Property 4)
    - **Property 4: Priority constraint**
    - **Validates: Requirements 2.4**
    - Submit orders with invalid priority values and assert validation rejection; submit valid values and assert acceptance
  - [x] 4.4 Add `show`, `edit`, and `update` methods to `RisOrderController`; `update` validates editable fields and enforces that status is still pre-report
    - _Requirements: 2.1, 2.4, 2.5, 2.6_
  - [x] 4.5 Add `assign` method to `RisOrderController`; validates `radiologist_profile_id`, sets it on the order, transitions status to `Assigned`; enforce RBAC (radiology-supervisor or admin)
    - _Requirements: 4.1, 4.2, 11.2_
  - [x] 4.6 Write property test for radiologist assignment updating status (Property 6)
    - **Property 6: Radiologist assignment updates status**
    - **Validates: Requirements 4.1, 4.2**
    - Assign a radiologist to 100 Pending orders and assert each transitions to `Assigned` with `radiologist_profile_id` set
  - [x] 4.7 Add `addStudyUid` (GET modal view) and `storeStudyUid` (POST) methods; `storeStudyUid` validates uniqueness of `study_instance_uid` and persists it
    - _Requirements: 5.1, 5.3_
  - [x] 4.8 Write property test for StudyInstanceUID uniqueness (Property 8)
    - **Property 8: StudyInstanceUID uniqueness**
    - **Validates: Requirements 5.3**
    - Attempt to store the same UID on two distinct orders and assert the second is rejected
  - [x] 4.9 Add `linkPatient` method; validates `patient_id`, sets it on the order and on the associated report (if exists), enforces RBAC (radiology-supervisor, receptionist, or admin), and prevents re-linkage without supervisor role
    - _Requirements: 8.1, 8.2, 8.4, 8.5, 11.4_
  - [x] 4.10 Write property test for patient linkage preserving demographics (Property 14)
    - **Property 14: Patient linkage stores patient_id and preserves demographics**
    - **Validates: Requirements 8.1, 8.2, 8.4**
    - Link a patient to 100 orders and assert `patient_id` is set while all four demographic fields remain unchanged
  - [x] 4.11 Add `viewer` method; resolves the DICOM viewer URL from `study_instance_uid` and redirects; returns 404 if no UID is set
    - _Requirements: 5.2_

- [x] 5. Checkpoint — ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

- [x] 6. RisReportController
  - [x] 6.1 Create `app/Http/Controllers/RisReportController.php` with `create` (GET findings form) and `store` (POST) methods; `store` enforces that the order has an assigned radiologist, validates non-empty findings, creates `RisReport`, transitions order to `Reported`, creates `RadiologistEarning` using category rate; returns descriptive error if no rate configured; enforce RBAC (active RadiologistProfile or admin)
    - _Requirements: 6.1, 6.2, 6.3, 6.4, 6.5, 11.2_
  - [x] 6.2 Write property test for findings blocked without assigned radiologist (Property 7)
    - **Property 7: Findings blocked without assigned radiologist**
    - **Validates: Requirements 4.3**
    - Attempt findings submission on orders with no `radiologist_profile_id` and assert rejection
  - [x] 6.3 Write property test for empty findings rejection (Property 10)
    - **Property 10: Empty findings rejected**
    - **Validates: Requirements 6.2**
    - Submit whitespace-only strings (`' '`, `"\t"`, `"\n"`, etc.) and assert validation errors with no `RisReport` created
  - [x] 6.4 Write property test for report creation on findings submission (Property 9)
    - **Property 9: Report creation on findings submission**
    - **Validates: Requirements 6.1, 6.3**
    - Submit valid findings 100 times and assert exactly one `RisReport` is created per order and status transitions to `Reported`
  - [x] 6.5 Write property test for earning created on report submission (Property 11)
    - **Property 11: Earning created on report submission**
    - **Validates: Requirements 6.4**
    - Submit valid findings and assert a `RadiologistEarning` with correct `amount` and `status = pending` is created
  - [x] 6.6 Add `edit` and `update` methods; `update` enforces that the report is not yet approved; enforce that only the submitting radiologist or admin can edit
    - _Requirements: 6.6_
  - [x] 6.7 Add `approve` method; sets `approved_by`, `approved_at`, `is_approved = true` on the report, transitions order to `Completed`; enforce RBAC (radiology-supervisor or admin)
    - _Requirements: 7.1, 7.2_
  - [x] 6.8 Write property test for approval recording approver, timestamp, and completing order (Property 12)
    - **Property 12: Approval records approver, timestamp, and completes order**
    - **Validates: Requirements 7.1, 7.2**
    - Approve 100 reports and assert `approved_by`, non-null `approved_at`, and order `status === 'Completed'` for each
  - [x] 6.9 Add `print` method; aborts if report is not approved; renders print view
    - _Requirements: 7.3, 7.4_
  - [x] 6.10 Write feature test for print blocked on unapproved report
    - Assert GET to print route on unapproved report returns non-2xx / redirects with error

- [x] 7. Livewire RisWorklist component
  - [x] 7.1 Create `app/Livewire/Ris/RisWorklist.php` with public filter properties (`search`, `status`, `categoryId`, `priority`, `dateFrom`, `dateTo`, `perPage`), an `updating()` hook that calls `resetPage()`, and a `render()` method that builds a branch-scoped, paginated query applying all active filters; expose a `getFilteredQuery()` method for testability
    - _Requirements: 9.1, 9.2, 9.3, 9.4, 10.2_
  - [x] 7.2 Write property test for worklist filter correctness (Property 16)
    - **Property 16: Worklist filter correctness**
    - **Validates: Requirements 9.1, 9.2, 9.3**
    - Seed 100 orders with random statuses/categories/priorities and assert that for any single-filter combination every returned order satisfies the filter and no matching order is omitted
  - [x] 7.3 Write property test for branch isolation invariant (Property 17)
    - **Property 17: Branch isolation invariant**
    - **Validates: Requirements 10.1, 10.2**
    - Create orders across two branches and assert the worklist for branch A never returns orders from branch B

- [x] 8. Views
  - [x] 8.1 Create `resources/views/ris/orders/index.blade.php` — extends app layout, hosts `<livewire:ris.worklist />`, includes a "New Order" button
    - _Requirements: 9.1_
  - [x] 8.2 Create `resources/views/ris/orders/create.blade.php` — form with subject demographics fields, RadiologyTest selector (grouped by category), priority selector, optional referring clinician/facility, clinical indication
    - _Requirements: 2.1, 2.3, 2.4, 2.5, 2.6_
  - [x] 8.3 Create `resources/views/ris/orders/show.blade.php` — displays order details, current status, linked report summary, DICOM viewer link (if UID set), assign and link-patient action buttons
    - _Requirements: 4.1, 5.2, 8.1_
  - [x] 8.4 Create `resources/views/ris/orders/edit.blade.php` — pre-populated edit form for order fields
    - _Requirements: 2.1, 2.4, 2.5, 2.6_
  - [x] 8.5 Create `resources/views/ris/orders/add-study-uid-modal.blade.php` — modal/form for entering `StudyInstanceUID`
    - _Requirements: 5.1_
  - [x] 8.6 Create `resources/views/ris/orders/assign-modal.blade.php` — modal/form for selecting and assigning a radiologist
    - _Requirements: 4.1_
  - [x] 8.7 Create `resources/views/ris/reports/create.blade.php` — findings textarea form
    - _Requirements: 6.1, 6.2_
  - [x] 8.8 Create `resources/views/ris/reports/edit.blade.php` — pre-populated findings edit form
    - _Requirements: 6.6_
  - [x] 8.9 Create `resources/views/ris/reports/print.blade.php` — print layout containing subject demographics, study details (modality, test name, date), findings, radiologist name, approval details, branch/facility name
    - _Requirements: 7.4_
  - [x] 8.10 Write property test for print view containing required fields (Property 13)
    - **Property 13: Print output contains required fields**
    - **Validates: Requirements 7.4**
    - Render the print view for 100 approved reports with varied data and assert each rendered output contains subject name, test name, findings, radiologist name, approval timestamp, and branch name
  - [x] 8.11 Create `resources/views/livewire/ris/worklist.blade.php` — filter controls (search input, status/category/priority selects, date range pickers) and paginated orders table with status badges and action links
    - _Requirements: 9.1, 9.2, 9.3_

- [x] 9. Checkpoint — ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

- [x] 10. Integration: sidebar navigation and branch settings
  - [x] 10.1 Add a RIS nav item to the sidebar partial, gated by `@if($branchSettings->ris_mode_enabled)`, using icon `ti tabler-radioactive`, linking to `route('app.ris.orders.index')`
    - _Requirements: 1.2, 1.3_
  - [x] 10.2 Add a `ris_mode_enabled` toggle field to the branch settings edit view (boolean toggle input)
    - _Requirements: 1.1, 1.4_
  - [x] 10.3 Ensure `BranchSettingsController` (or equivalent) handles saving `ris_mode_enabled` from the form
    - _Requirements: 1.1_

- [x] 11. Integration: patient radiology history
  - [x] 11.1 Update the patient radiology history view/query to also fetch `RisOrder` records where `patient_id` matches the current patient, presenting them alongside standard `RadiologyRequest` records
    - _Requirements: 8.3_
  - [x] 11.2 Write property test for linked order appearing in patient radiology history (Property 15)
    - **Property 15: Linked order appears in patient radiology history**
    - **Validates: Requirements 8.3**
    - Link 100 orders to a patient and assert each appears in the patient's radiology history query result

- [x] 12. RBAC enforcement tests
  - [x] 12.1 Write property test for RBAC enforcement across all restricted actions (Property 18)
    - **Property 18: RBAC enforcement**
    - **Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.5**
    - For each restricted action (order creation, assignment, findings submission, approval, patient linkage), assert that a user without the required role receives a 403 response

- [x] 13. Final checkpoint — ensure all tests pass
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- Tasks marked with `*` are optional and can be skipped for a faster MVP
- Each property-based test must include a comment tag: `// Feature: standalone-ris, Property {N}: {property_text}`
- Property tests must run a minimum of 100 iterations
- The `getFilteredQuery()` method on `RisWorklist` is required for testability of Property 16
- Existing `radiology_result_id` on `RadiologistEarning` must remain untouched for backward compatibility
- All RIS routes sit inside the existing `auth` + `ensure-active-branch` middleware group
