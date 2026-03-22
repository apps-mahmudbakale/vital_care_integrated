# Requirements Document

## Introduction

The Standalone RIS (Radiology Information System) is a self-contained radiology workflow module carved out of the existing patient-tied radiology module. It enables radiology departments to receive, process, and report imaging studies for any patient — including walk-ins and external referrals — without requiring the subject to be a registered patient in the EMR. The module is toggleable per branch and integrates with the existing Orthanc PACS, DICOM viewer, radiologist profiles, and earnings infrastructure.

## Glossary

- **RIS**: Radiology Information System — the standalone module described in this document.
- **RIS_Study**: A radiology study record created within the standalone RIS, analogous to a `RadiologyRequest` but not requiring a registered patient.
- **Walk_In**: A subject who arrives for imaging without a prior appointment or EMR registration.
- **External_Referral**: A study ordered by a clinician or facility outside the EMR.
- **Subject**: The person being imaged. May be a registered `Patient` or an unregistered individual (walk-in / external referral).
- **RIS_Order**: An imaging order created in the standalone RIS, capturing subject demographics and the requested modality/test.
- **Modality**: The imaging technology used (X-Ray, CT, MRI, Ultrasound, Fluoroscopy, Mammography, etc.).
- **DICOM_Study**: A study stored in the Orthanc PACS, identified by a `StudyInstanceUID`.
- **Radiologist**: A user with an active `RadiologistProfile` in the system.
- **RIS_Report**: The structured findings document produced by a Radiologist for a RIS_Study.
- **Patient_Linkage**: The act of associating a previously unregistered Subject with a registered Patient record.
- **Branch**: A physical facility location, identified by a `Branch` model with associated `BranchSettings`.
- **RIS_Mode**: The feature flag that enables the standalone RIS for a given Branch.
- **System**: The standalone RIS module as a whole.

---

## Requirements

### Requirement 1: RIS Mode Toggle

**User Story:** As an administrator, I want to enable or disable the standalone RIS per branch, so that only branches that operate as standalone radiology centres use this workflow.

#### Acceptance Criteria

1. THE System SHALL add a `ris_mode_enabled` boolean setting to `BranchSettings`, defaulting to `false`.
2. WHEN an administrator sets `ris_mode_enabled` to `true` for a branch, THE System SHALL make the standalone RIS navigation and routes accessible to users of that branch.
3. WHEN `ris_mode_enabled` is `false` for a branch, THE System SHALL hide all standalone RIS navigation items and deny access to standalone RIS routes for users of that branch.
4. THE System SHALL allow `ris_mode_enabled` to be toggled independently of the existing `show_radiology` setting.

---

### Requirement 2: Walk-In / External Referral Order Creation

**User Story:** As a radiology receptionist, I want to create an imaging order for a subject who is not registered in the EMR, so that walk-ins and externally referred patients can be imaged without delay.

#### Acceptance Criteria

1. WHEN a user creates a RIS_Order, THE System SHALL accept the following subject demographics without requiring a registered Patient: full name, date of birth, sex, and an optional phone number.
2. THE System SHALL generate a unique `order_ref` for each RIS_Order at creation time.
3. WHEN a user creates a RIS_Order, THE System SHALL require selection of a RadiologyTest (which carries the Modality via its RadiologyCategory).
4. WHEN a user creates a RIS_Order, THE System SHALL allow selection of priority: Routine, Urgent, or STAT.
5. WHEN a user creates a RIS_Order, THE System SHALL allow an optional referring clinician name and referring facility name to be recorded.
6. WHEN a user creates a RIS_Order, THE System SHALL allow an optional clinical indication / request note to be recorded.
7. THE System SHALL set the initial status of every new RIS_Order to `Pending`.

---

### Requirement 3: Modality Support

**User Story:** As a radiologist, I want all imaging modalities to be supported in the standalone RIS, so that any type of study can be ordered and reported.

#### Acceptance Criteria

1. THE System SHALL support all modalities available through the existing `RadiologyCategory` and `RadiologyTest` models, including X-Ray, CT, MRI, Ultrasound, Fluoroscopy, and Mammography.
2. WHEN a user creates a RIS_Order, THE System SHALL display available RadiologyTests grouped by their RadiologyCategory (modality group).
3. THE System SHALL not restrict RIS_Order creation to any subset of modalities.

---

### Requirement 4: Radiologist Assignment

**User Story:** As a radiology supervisor, I want to assign a radiologist to a study, so that accountability and earnings tracking are maintained.

#### Acceptance Criteria

1. WHEN a RIS_Order exists with status `Pending`, THE System SHALL allow an authorised user to assign an active Radiologist to the RIS_Order.
2. WHEN a Radiologist is assigned to a RIS_Order, THE System SHALL update the RIS_Order status to `Assigned`.
3. IF a RIS_Order has no active Radiologist assigned, THEN THE System SHALL prevent findings from being submitted for that RIS_Order.
4. THE System SHALL allow reassignment of the Radiologist on a RIS_Order before a RIS_Report is finalised.

---

### Requirement 5: DICOM Study Linkage

**User Story:** As a radiologist, I want to link a DICOM study from Orthanc PACS to a RIS_Order, so that I can view images while writing the report.

#### Acceptance Criteria

1. WHEN a Radiologist is assigned to a RIS_Order, THE System SHALL allow a `StudyInstanceUID` to be associated with the RIS_Order.
2. WHEN a valid `StudyInstanceUID` is stored on a RIS_Order, THE System SHALL provide a link to open the DICOM_Study in the configured DICOM viewer (Weasis or OHIF).
3. THE System SHALL enforce uniqueness of `StudyInstanceUID` across all RIS_Order records.
4. IF a `StudyInstanceUID` is not yet associated with a RIS_Order, THEN THE System SHALL allow findings submission to proceed without it, recording the report as pending image attachment.

---

### Requirement 6: Findings and Report Submission

**User Story:** As a radiologist, I want to record findings and generate a report for a study, so that the referring clinician receives a complete radiology report.

#### Acceptance Criteria

1. WHEN a Radiologist submits findings for a RIS_Order, THE System SHALL create a RIS_Report record linked to the RIS_Order.
2. THE System SHALL require the findings field to be non-empty before a RIS_Report can be submitted.
3. WHEN a RIS_Report is submitted, THE System SHALL update the RIS_Order status to `Reported`.
4. WHEN a RIS_Report is submitted, THE System SHALL create a `RadiologistEarning` record using the Radiologist's category-specific rate, consistent with the existing earnings model.
5. IF the Radiologist's `RadiologistProfile` has no rate configured for the study's RadiologyCategory, THEN THE System SHALL reject the findings submission and return a descriptive error message.
6. THE System SHALL allow a RIS_Report to be updated by the submitting Radiologist before it is approved.

---

### Requirement 7: Report Approval and Printing

**User Story:** As a radiology supervisor, I want to approve and print reports, so that only verified reports are released to referring clinicians.

#### Acceptance Criteria

1. WHEN an authorised user approves a RIS_Report, THE System SHALL record the approving user and the approval timestamp on the RIS_Report.
2. WHEN a RIS_Report is approved, THE System SHALL update the RIS_Order status to `Completed`.
3. THE System SHALL allow printing of a RIS_Report only after it has been approved.
4. THE System SHALL render the printed RIS_Report with: subject demographics, study details (modality, test name, date), findings text, radiologist name, approval details, and branch/facility name.

---

### Requirement 8: Walk-In to Registered Patient Linkage

**User Story:** As a receptionist, I want to link a walk-in study to a registered patient after the fact, so that the study appears in the patient's medical history.

#### Acceptance Criteria

1. WHEN a RIS_Order has no linked Patient, THE System SHALL allow an authorised user to search for and link a registered Patient to that RIS_Order.
2. WHEN a Patient is linked to a RIS_Order, THE System SHALL store the `patient_id` on the RIS_Order and on the associated RIS_Report (if one exists).
3. WHEN a Patient is linked to a RIS_Order, THE System SHALL make the RIS_Study visible in the patient's radiology history within the standard EMR radiology module.
4. THE System SHALL preserve the original walk-in subject demographics on the RIS_Order even after Patient linkage.
5. WHEN a RIS_Order already has a linked Patient, THE System SHALL prevent re-linkage to a different Patient without explicit supervisor authorisation.

---

### Requirement 9: Worklist and Study Management

**User Story:** As a radiology technician, I want a worklist view of all RIS studies, so that I can track the status of every order in the department.

#### Acceptance Criteria

1. THE System SHALL display a paginated worklist of all RIS_Orders for the active branch, ordered by creation date descending.
2. THE System SHALL allow filtering the worklist by status (Pending, Assigned, Reported, Completed), modality/category, priority, and date range.
3. THE System SHALL allow searching the worklist by subject name or `order_ref`.
4. WHEN a RIS_Order status changes, THE System SHALL reflect the updated status in the worklist without requiring a full page reload.

---

### Requirement 10: Branch Isolation

**User Story:** As a system administrator, I want RIS studies to be scoped to the branch where they were created, so that multi-branch deployments do not mix data.

#### Acceptance Criteria

1. THE System SHALL associate every RIS_Order with the `branch_id` of the active branch at creation time.
2. WHILE a user is operating under a specific branch, THE System SHALL display only RIS_Orders belonging to that branch.
3. THE System SHALL apply the `BranchAware` trait (or equivalent scoping) to the RIS_Order model.

---

### Requirement 11: Access Control

**User Story:** As an administrator, I want role-based access control over RIS actions, so that only authorised staff can perform sensitive operations.

#### Acceptance Criteria

1. THE System SHALL restrict RIS_Order creation to users with the `radiology-receptionist`, `radiologist`, or `admin` role.
2. THE System SHALL restrict findings submission to users with an active `RadiologistProfile` or the `admin` role.
3. THE System SHALL restrict RIS_Report approval to users with the `radiology-supervisor` or `admin` role.
4. THE System SHALL restrict Patient_Linkage to users with the `radiology-supervisor`, `receptionist`, or `admin` role.
5. IF a user attempts an action they are not authorised to perform, THEN THE System SHALL return a 403 response or display a descriptive access-denied message.
