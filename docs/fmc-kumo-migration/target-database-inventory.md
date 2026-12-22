# FMC Kumo Target Database Inventory

MySQL `fmc_kumo_migration` — exact clone of the live app database `emr_main`
(150 tables, Laravel 12 schema). All timestamps `timestamp`, IDs `bigint`.

## Core tables used by the migration

### patients
`id, branch_id, hospital_no, user_id (NOT NULL → users.id), middlename,
gender ('Male'/'Female'), phone, date_of_birth, religion_id (→religions),
marital_status, occupation, state_of_residence, lga_of_residence,
next_of_kin_{name,relationship,phone,address}, residential_address,
state_of_origin, lga_of_origin, tribe, disability, hmo_id, hmo_plan_id,
member_no, plan_valid_from/to, dependent, principal_id, tag_id, deleted_at`

- `user_id` is **required** — every patient needs a `users` row.
- `hospital_no` varchar — existing dev values are `0001`–`0020`.
- No firstname/lastname on patients — names live on `users`.

### users
`id, firstname, lastname, phone, email, password, preferred_branch_id, ...`

### Encounters / clinical
- `check_ins` — visits: `branch_id, patient_id, check_in_date, clinic_id,
  appointment_type_id, specialty_id, appointment_id, status, charted_at`
- `appointments`, `queue_entries`, `consulting_rooms`
- `diagnoses` — `patient_id, check_in_id, icd_10_id, notes,
  presenting_complain, treatment_plan, status, user_id,
  antenatal_enrollment_id, antenatal_visit_id`
- `vitals` (single-row per visit) + `vital_readings` (per-reference values:
  `patient_id, vital_reference_id, value, check_in_id, user_id`)
- `allergies` — `patient_id, allergy_name, reaction, severity, user_id`
- `nursing_notes` — `admission_id, user_id, note`
- `progress_reports` — `admission_id, user_id, report`
- `patient_documents` — `patient_id, title, document_type, file_path, notes`

### Admissions
`admissions` — `admission_no, branch_id, patient_id, ward_id, bed_id,
consultant_id, status, reason, outcome, cause_of_death, is_critical,
admitted_at, bed_charged_through, expected_discharge_at, discharged_at,
discharged_by, settlement_waiver_reason`
`wards` (name, location, nursing_charge), `beds` (ward_id, name, price, status)
`admission_transfers`

### Laboratory
`lab_requests` — `queue_entry_id, branch_id, patient_id, check_in_id,
test_id (→lab_tests), user_id, request_note, request_ref, priority, status,
specimen_received_at, antenatal_*`
`lab_tests` (name, price, lab_category_id), `lab_categories`,
`lab_parameters`, `lab_result_items`, `lab_results`,
`lab_template_items`, `lab_templates`, `investigation_orders`
(radiology shares `investigation_orders` with `investigatable_type`)

### Pharmacy
`drug_requests` — `queue_entry_id, branch_id, patient_id, drug_id,
quantity, fulfilled_quantity, dosage, instruction, frequency, duration,
duration_unit, status, collected_at, store_id, check_in_id, bill_ref`
`drugs`, `drug_batches`, `pharmacy_stores`, `drug_categories`, `drug_forms`,
`drug_generics`, `drug_uoms`, `drug_manufacturers`, `prescriptions` (simpler
alternate table), `stock_movements`

### Procedures / radiology
`procedure_orders` — `queue_entry_id, branch_id, check_in_id, patient_id,
procedure_id, icd_10_id, notes, status, start_time, end_time, user_id`
`procedures`, `procedure_categories`, `procedure_notes`,
`procedure_checklist_items`, `procedure_consents`
`radiology_requests` — `queue_entry_id, branch_id, patient_id, check_in_id,
radiology_test_id, request_note, request_ref, priority, status, findings`
`radiology_tests`, `radiology_categories`, `radiology_results`

### Financial
`billings` — the charge ledger: `branch_id, service, service_id,
service_item_id, user_id (patient user or patient id — ambiguous, see
`Billing::chargePatient()`), quantity, amount, gross_amount,
covered_amount, payable_amount, written_off_amount, co_pay_snapshot,
is_insurance_bill, auth_code, is_approved, is_transferred, bill_ref,
admission_id, payer_id, plan_id, status, dialysis_session_id,
patient_medical_report_id`
`payments` — `billing_id, bill_ref, cashpoint_id, paid_by, plan_id,
payment_method, paying_amount, user_id, notes`
`invoice_lines` (invoice_id, billing_id, amount), `invoices`
(number, patient_id, plan_id, invoice_date, period_start/end, status, total)
`refund_requests` — `patient_id, wallet_id, amount, status, ...`
`wallet`, `wallet_transaction`, `cash_points`, `payment_methods`,
`sponsor_payments`, `sponsor_payment_allocations`

### Insurance / HMO
`hmo_plans` (name, code, hmo_id, is_insurance, is_default, coverage_limit,
enrollment_amount, signup_amount), `hmo_groups`, `hmo_service_prices`,
`branch_service_availability`

### Staff / org
`users`, `staff_profiles` (user_id, department_id, employee_id, job_title,
employment_type, status, ...), `departments`, `specialties`, `clinics`,
`branches`, `branch_settings`, `branch_user`, `roles`, `permissions` (Spatie)

### Specialties
Full antenatal (`antenatal_enrollments`, `_visits`, `_notes`,
`_packages*`), dialysis (`dialysis_*` ~20 tables), dental, ophthalmology
tables exist — map only where source data exists (antenatal: 32 enrolments;
dialysis/consumables/vaccination/wellness/medicalreport: ~0 rows).

## Migration bookkeeping tables (added by MigrationSchema)

`migration_patient_mapping`, `migration_record_mapping`,
`migration_batches`, `migration_errors` — all on `fmc_target`.
