# FMC Kumo Source Database Inventory

PostgreSQL `fmc_kumo_source` — Django application (`django.db.backends.postgresql_psycopg2`),
242 public tables across these apps: `main`, `auth`, `lab`, `pharmacy`,
`admissions`, `radiology`, `procedures`, `billing`, `antenatal`, `labour`,
`dialysis`, `consumables`, `vaccination`, `wellness`, `medicalreport`, `store`,
`django`. Each app also has `historical*` tables (simple-history audit trail) —
these are **excluded from migration** except where noted.

## Record counts (live tables only)

| Table | Rows | Notes |
| ----- | ---- | ----- |
| main_patient | 4,777 | Core patient registry |
| main_patientvisit | 6,440 | Encounters/visits |
| main_patientvital | 41,242 | Vital sign readings (polymorphic: visit/admission/labour) |
| main_patientdiagnosis | — | Per-encounter diagnoses |
| main_diagnosis | 95,841 | **ICD-like diagnosis dictionary** (code, name, parent) |
| main_consultationnote | 7,987 | SOAP/consult notes |
| main_queue | 36,904 | Queue/attendance |
| main_appointment | 7,105 | Appointments |
| main_bill | 68,378 | **Primary financial ledger** (charges) |
| main_bill_lines_paid_for | 73,492 | Bill→bill payment allocation links |
| main_paymentmethod | 4 | Cash, POS, transfer, etc. |
| main_serviceitem | 846 | Chargeable services (generic FK via content_type) |
| main_insurance | 4,677 | Patient insurance/HMO enrolment records |
| main_hmocompany | 35 | HMO companies |
| main_plan | — | Insurance plans |
| main_staff | 306 | Staff (extends auth_user via user_ptr_id) |
| auth_user | 306 | Django users (staff logins) |
| admissions_admission | 805 | Inpatient admissions |
| admissions_ward / _bed | — | Ward/bed master |
| admissions_progressnote | 23,702 | Inpatient progress notes |
| lab_patientlab | 12,936 | Lab requests |
| lab_lab | 59 | Lab test master |
| lab_labresult / _data | 5,261 / 22,135 | Results + parameter values |
| lab_requestspecimen / _receivedspecimen | ~9.5k each | Specimen tracking |
| pharmacy_drug | 366 | Drug master |
| pharmacy_patientprescription | 11,175 | Prescriptions |
| pharmacy_patientprescriptionline | 24,447 | Prescription line items |
| procedures_procedure | 236 | Procedure master |
| procedures_patientprocedure | — | Performed procedures |
| radiology_scan | 137 | Imaging test master |
| radiology_patientscan | 3,744 | Imaging requests |
| radiology_patientscannote | 1,318 | Radiology reports |
| antenatal_enrolment | 32 | Antenatal enrolments |
| labour_labourprofile | 6 | Labour records |
| dialysis_patientdialysis | 0 | No dialysis activity |
| consumables_patientconsumable | 1 | Effectively unused |
| vaccination_patientvaccine | 0 | Unused |
| wellness_patientwellness | 0 | Unused |
| medicalreport_patientreport | 0 | Unused |
| billing_invoice | 1 | Invoice module barely used |
| billing_invoiceline / _refund | 0 / 2 | |
| main_contact | 4,086 | Patient phone numbers |
| main_branch | 2 | Only "FMC, Kumo" usable (id 2 is corrupt: "ARTOVASTATIN 20MG") |
| store_requisition | — | Store module |

## Key source tables → columns (abridged)

### main_patient
`id, date_registered, email, surname, first_name, other_names,
folder_number, date_of_birth, dob_is_approximate, gender, address_residence,
address_origin, system_id (e.g. CID000002), marital_status, occupation,
next_of_kin_{name,relationship,phone,address}, deceased, temp_balance,
blood_group_id, branch_registered_id, create_uid_id, genotype_id,
lga_origin_id, lga_residence_id, religion_id, state_origin_id,
state_residence_id`

- `folder_number` = hospital/folder number (sparse); `system_id` = `CID%06d`.
- **No phone column** — phones live in `main_contact` (1..n per patient).
- gender: `m`/`f`.

### main_patientvisit
`id, create_time, triage_time, triage_note, concluded_on, status,
is_referred, follow_up, appointment_id, concluded_by_id, create_uid_id,
location_id, parent_id (follow-up chain), triage_by_id, cancellation_reason`

### main_patientvital
`id, value, create_date, edit_date, admission_id, create_uid_id,
edit_user_id, labour_id, patient_id, route_id, type_id (→main_vital),
visit_id, abnormal` — one row per reading; `type_id` → `main_vital`
(name/unit/limits); `route_id` → `main_vitalroute`.

### main_patientdiagnosis
`id, create_date, status, comment, admission_id, antenatal_id,
create_uid_id, diagnosis_id (→main_diagnosis), patient_id, visit_id`

### main_consultationnote
Clinical consultation notes keyed to visits/admissions.

### admissions_admission
`id, critical, create_date, reason, status, anticipated_discharge_date,
outcome, discharge_date, bed_id, cause_of_death_{primary,secondary},
create_uid, discharge_user_id, patient_id, ward_id`

### lab_patientlab
`id, create_date, status, urgent, request_note, result_date, admission_id,
antenatal_id, create_uid_id, lab_id (→lab_lab), location_id, lr_group_id,
patient_id, referer_id, visit_id, cancellation_reason, cancelled_by_id,
cancelled_date` — results in `lab_labresult` → `lab_labresultdata`.

### pharmacy_patientprescription / _line
Header: `id, create_date, admission_id, antenatal_id, create_uid_id,
patient_id, visit_id`. Lines: `dose, frequency, duration,
duration_type, quantity, comment, batch_id, drug_id, generic_id,
status, collected_by, cancellation_reason`.

### procedures_patientprocedure
`id, create_date, status, cancelled, cancel_date, outcome, anaesthesia_id,
create_uid_id, patient_id, procedure_id, theatre_id, visit_id,
cancellation_reason` — diagnoses in `procedures_patientprocedure_diagnoses`.

### radiology_patientscan / _scannote
`scan_id (→radiology_scan), status, request_note, approve_date,
admission_id, antenatal_id, patient_id, referer_id, visit_id` +
`patientscannote` = report text.

### main_bill (financial ledger — the important one)
`id, active, date, amount, unit_price, quantity, amount_type, bill_type,
value_to_pay, value_paid, augmented_offsetting, is_capitation, auth_code,
payment_reference, is_approved, narration, is_transferred, is_claimed,
is_validated, is_follow_up, paid, is_miscellaneous, is_nursing_charge,
date_last_modified, appointment_id, branch_id, generator_id, location_id,
parent_id, patient_id, patient{antenatal,bedcharge,consumable,dialysis,
lab,medicalreport,packagesubscription,prescription,procedure,scan,
vaccine,visit,wellness}_id (polymorphic links), payer_id, payment_method_id,
referer_id, service_id, user_last_modified_id, date_paid`

- `bill_type` / `amount_type` classify the charge; the `patient*_id` columns
  link each bill to its source clinical record.
- Payments are recorded on the bill itself (`value_paid`, `date_paid`,
  `paid`, `payment_method_id`) plus `main_bill_lines_paid_for` allocation
  links between bills.
- `billing_invoice` module is essentially unused (1 invoice) — **do not**
  use it as the financial target source; `main_bill` is authoritative.

## Django staff model

`auth_user` (id, username, first/last name, email, is_active) +
`main_staff` (user_ptr_id → auth_user, gender, branch_id, department_id,
job_position_id) + `main_staff_roles`. Map `auth_user` → `users`,
`main_staff.department_id` → `departments`, `main_position` → job title.
