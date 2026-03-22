# Requirements Document

## Introduction

This feature introduces multi-branch support to the hospital EMR system. A hospital may operate
across multiple physical locations (branches). The system must allow administrators to define and
manage branches, assign users to one or more branches, scope clinical and operational data to a
branch, and allow authorized users to switch their active branch context. All existing models
(Patient, Admission, CheckIn, Appointment, LabRequest, RadiologyRequest, DrugRequest,
ConsumableRequest, DialysisSession, ProcedureOrder, AntenatalEnrollment, Billing) must be
branch-aware. Global administrators retain cross-branch visibility for reporting and oversight.

## Glossary

- **Branch**: A distinct physical or operational location of the hospital (e.g., "Main Campus", "Annex Clinic").
- **Active_Branch**: The branch currently selected by a logged-in user as their working context.
- **Branch_Manager**: A user with the `manage-branch` permission, responsible for administering a specific branch.
- **Super_Admin**: A user with the `super-admin` role who has unrestricted access across all branches.
- **Branch_Scope**: The automatic filtering of queries so that only records belonging to the Active_Branch are returned.
- **Branch_Assignment**: The association between a User and one or more Branches.
- **System**: The hospital EMR Laravel application.
- **BranchSettings**: Per-branch configuration that overrides or extends SystemSettings for a specific branch.
- **Hospital_Number**: The unique patient identifier, which may be prefixed per branch.

---

## Requirements

### Requirement 1: Branch Management

**User Story:** As a Super_Admin, I want to create and manage hospital branches, so that the system can support multiple physical locations.

#### Acceptance Criteria

1. THE System SHALL provide a Branch model with the fields: `name`, `code`, `address`, `phone`, `email`, `is_active`, and `hospital_number_prefix`.
2. WHEN a Super_Admin submits a valid branch creation form, THE System SHALL persist the new Branch and return a success response.
3. WHEN a Super_Admin submits a branch creation form with a duplicate `code`, THE System SHALL reject the request and return a validation error identifying the duplicate field.
4. WHEN a Super_Admin deactivates a Branch, THE System SHALL prevent new records from being created under that Branch.
5. THE System SHALL allow a Super_Admin to update any Branch field except `code` after creation.
6. THE System SHALL display all Branches in the settings panel, ordered alphabetically by `name`.

---

### Requirement 2: User–Branch Assignment

**User Story:** As a Super_Admin, I want to assign users to one or more branches, so that each user can only operate within their permitted locations.

#### Acceptance Criteria

1. THE System SHALL maintain a many-to-many relationship between User and Branch via a `branch_user` pivot table.
2. WHEN a Super_Admin assigns a User to a Branch, THE System SHALL record the assignment in the `branch_user` pivot table.
3. WHEN a Super_Admin removes a User from a Branch, THE System SHALL delete the corresponding pivot record.
4. IF a User has no Branch_Assignment, THEN THE System SHALL deny that User access to any branch-scoped resource and redirect to an error page.
5. WHEN a User is assigned to exactly one Branch, THE System SHALL automatically set that Branch as the User's Active_Branch upon login.
6. THE System SHALL allow a Super_Admin to view all Branch_Assignments for any User.

---

### Requirement 3: Active Branch Selection

**User Story:** As a user assigned to multiple branches, I want to select my active branch, so that my session is scoped to the correct location.

#### Acceptance Criteria

1. WHEN a User with multiple Branch_Assignments logs in, THE System SHALL prompt the User to select an Active_Branch before accessing any branch-scoped resource.
2. WHEN a User selects a valid Branch from their assigned branches, THE System SHALL store the Active_Branch identifier in the authenticated session.
3. WHEN a User attempts to set an Active_Branch to a Branch not in their Branch_Assignment, THE System SHALL reject the request and return a 403 response.
4. THE System SHALL display the Active_Branch name persistently in the navigation bar during the session.
5. WHEN a User switches Active_Branch mid-session, THE System SHALL update the session and redirect the User to the dashboard.
6. WHILE a User session is active, THE System SHALL apply Branch_Scope using the Active_Branch for all data queries.

---

### Requirement 4: Branch-Scoped Data Access

**User Story:** As a clinical user, I want all records I create and view to be automatically scoped to my active branch, so that I never accidentally access or modify another branch's data.

#### Acceptance Criteria

1. WHEN a User creates a Patient record, THE System SHALL associate that Patient with the User's Active_Branch.
2. WHEN a User creates any of the following records — Admission, CheckIn, Appointment, LabRequest, RadiologyRequest, DrugRequest, ConsumableRequest, DialysisSession, ProcedureOrder, AntenatalEnrollment, Billing — THE System SHALL associate that record with the User's Active_Branch.
3. WHILE a User session is active, THE System SHALL return only records belonging to the Active_Branch in all list and search views.
4. IF a User attempts to access a record belonging to a Branch outside their Branch_Assignment, THEN THE System SHALL return a 403 response.
5. THE System SHALL implement Branch_Scope via a reusable Laravel global scope or trait applied to all branch-aware models.
6. WHEN a NavbarSearch query is executed, THE System SHALL restrict results to records within the Active_Branch.

---

### Requirement 5: Super Admin Cross-Branch Access

**User Story:** As a Super_Admin, I want to view and manage data across all branches, so that I can perform hospital-wide oversight and reporting.

#### Acceptance Criteria

1. WHILE a Super_Admin session is active, THE System SHALL bypass Branch_Scope and return records from all Branches in administrative views.
2. THE System SHALL provide a branch filter control in all administrative list views, allowing a Super_Admin to filter records by a specific Branch.
3. WHEN a Super_Admin selects a specific Branch in the filter, THE System SHALL return only records belonging to that Branch.
4. THE System SHALL include a `branch_id` column in all report exports generated by a Super_Admin.

---

### Requirement 6: Branch-Aware Hospital Number Generation

**User Story:** As a Super_Admin, I want each branch to generate patient hospital numbers using its own prefix, so that patient identifiers are unique and traceable to their originating branch.

#### Acceptance Criteria

1. THE System SHALL use the `hospital_number_prefix` of the Active_Branch when generating a new Patient's `hospital_no`.
2. WHEN two Branches share the same `hospital_number_prefix`, THE System SHALL reject the second Branch's creation with a validation error.
3. THE System SHALL guarantee that generated `hospital_no` values are unique across all Branches.
4. IF the Active_Branch has no `hospital_number_prefix` set, THEN THE System SHALL fall back to the global `hospital_number_prefix` defined in SystemSettings.

---

### Requirement 7: Branch Settings

**User Story:** As a Branch_Manager, I want to configure branch-specific settings, so that each branch can operate with its own preferences without affecting other branches.

#### Acceptance Criteria

1. THE System SHALL support a BranchSettings record per Branch, storing overrides for: `show_laboratory`, `show_pharmacy`, `show_radiology`, `show_billing`, `show_admission`, `show_appointments`, `clinic_type`, and `auto_checkin`.
2. WHEN a branch-scoped page is rendered, THE System SHALL apply BranchSettings for the Active_Branch, falling back to SystemSettings for any field not overridden.
3. WHEN a Branch_Manager updates BranchSettings, THE System SHALL persist only the fields explicitly changed and leave unset fields as null (inheriting from SystemSettings).
4. IF a BranchSettings record does not exist for the Active_Branch, THEN THE System SHALL treat all settings as inherited from SystemSettings.

---

### Requirement 8: Branch Dashboard and Reporting

**User Story:** As a Branch_Manager, I want a branch-specific dashboard, so that I can monitor the operational status of my branch at a glance.

#### Acceptance Criteria

1. WHEN a Branch_Manager views the dashboard, THE System SHALL display metrics — including today's check-ins, active admissions, pending lab requests, and pending billing — scoped to the Active_Branch.
2. WHEN a Super_Admin views the reports section, THE System SHALL provide an option to aggregate data across all Branches or filter by a specific Branch.
3. THE System SHALL include `branch_id` and `branch_name` as available filter and grouping dimensions in all report queries.

---

### Requirement 9: Audit and Traceability

**User Story:** As a Super_Admin, I want every record to carry its originating branch, so that I can audit data provenance across the system.

#### Acceptance Criteria

1. THE System SHALL store a non-nullable `branch_id` foreign key on all branch-aware model tables via database migrations.
2. WHEN a branch-aware record is created without an explicit `branch_id`, THE System SHALL automatically populate `branch_id` from the creating User's Active_Branch.
3. THE System SHALL NOT allow `branch_id` to be changed on an existing record after creation.
4. WHEN a Branch is deleted, THE System SHALL prevent deletion if any branch-aware records reference that Branch, and return a descriptive error.
