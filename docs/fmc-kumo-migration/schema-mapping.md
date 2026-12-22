# FMC Kumo → Laravel Schema Mapping

Source: PostgreSQL `fmc_kumo_source` (Django). Target: MySQL `fmc_kumo_migration`
(Laravel 12, clone of `emr_main`). All FK ids are translated through
`migration_patient_mapping` / `migration_record_mapping` — source PKs are
never copied directly.

## Patients

| Source | Target | Transformation |
| ------ | ------ | -------------- |
| main_patient.first_name | users.firstname | direct |
| main_patient.surname | users.lastname | direct |
| main_patient.other_names | patients.middlename | direct |
| main_patient.folder_number / system_id | patients.hospital_no | folder_number else system_id else `FMC-{id}` |
| main_patient.gender (m/f) | patients.gender | → Male/Female |
| main_contact.phone (first row) | patients.phone + users.phone | digits kept as stored |
| main_patient.date_of_birth | patients.date_of_birth | date |
| main_patient.religion_id → main_religion.name | patients.religion_id | name match into `religions` |
| main_patient.marital_status / occupation | same names | direct |
| main_patient.state/lga_{residence,origin}_id → main_state/main_lga.name | patients.state_*/lga_* | id→name lookup |
| main_patient.address_residence | patients.residential_address | direct |
| main_patient.next_of_kin_* | patients.next_of_kin_* | direct |
| main_patient.branch_registered_id → main_branch | patients.branch_id | only "FMC, Kumo" exists → target `Main` (id 1) |
| main_patient.date_registered | patients/users created_at | preserved |
| main_patient.email | users.email | else `patient-{id}@fmc-kumo.migrated` |
| main_patient.deceased, temp_balance, blood_group_id, genotype_id, dob_is_approximate | — | **no target column** — retained via source linkage in mapping tables |
| auth_user (staff) | users + staff_profiles | see Staff |

## Staff / reference data

| Source | Target | Notes |
| ------ | ------ | ----- |
| auth_user + main_staff | users, staff_profiles | user_ptr_id join; department_id → departments by name; job_position_id → staff_profiles.job_title via main_position |
| main_department | departments | by name, create missing |
| main_branch | branches | "FMC, Kumo" → existing `Main` |
| admissions_ward | wards | by name; nursing_charge not in source |
| admissions_bed | beds | ward_id translated; status 'available' |
| main_clinic | clinics | by name |
| main_specialty | specialties | by name |
| main_appointmenttype | appointment_types | by name |
| main_vital (+route) | vital_references | name+unit; route appended to name if needed |
| main_paymentmethod | payment_methods | by name |
| main_diagnosis (code,name) | icd10s | code→`number`, name→`name` |
| pharmacy_drug + _category/_form/_generic/_uom/_manufacturer | drugs + drug_* lookups | name match/insert |
| procedures_procedure + _category | procedures + procedure_categories | price, description |
| radiology_scan + _category | radiology_tests + radiology_categories | |
| lab_lab + lab_category | lab_tests + lab_categories | template chain below |
| lab_template/parameter/templatedata | lab_templates/lab_template_items/lab_parameters | template_data → template_items (parameter by label, reference, unit) |
| main_hmocompany + main_plan | hmo_plans | plan → hmo_plans row (hmo_id → hmo_groups?) |
| main_serviceitem | service_items | description+category; content_type generic — matched by description where possible |

## Clinical

| Source | Target | Notes |
| ------ | ------ | ----- |
| main_patientvisit | check_ins | create_time→check_in_date+created_at; status mapped active/cancelled/concluded/blocked→same lowercase; location_id→clinic_id via main_location.clinic_id; concluded_on→charted_at; parent_id chain ignored (follow_up flag not in target) |
| main_appointment | appointments | start/end, status, clinic/specialty via mappings |
| main_consultationnote (type=complaint) | rich_texts on check_in | field=`presenting_complaint`, body=HTML |
| main_consultationnote (type=plan) | rich_texts on check_in | field=`treatment_plan` |
| main_consultationnote (admission_id) | rich_texts on admission? | stored as nursing/progress context — see notes |
| main_patientdiagnosis | diagnoses | diagnosis_id→icd10s; visit_id→check_ins; admission_id→admissions; comment→notes; create_uid→user_id |
| main_patientvital | vital_readings | type_id→vital_references; value text; visit/admission→check_in_id null (admission readings keep patient+created_at); abnormal flag → notes |
| main_patientallergy | allergies | allergen→allergy_name, reaction, type→severity mapping |
| main_patienteducation | — | no target equivalent; documented |
| main_patientdocument | patient_documents | file path preserved as notes (binaries not in dump) |

## Admissions

| Source | Target | Notes |
| ------ | ------ | ----- |
| admissions_admission | admissions | create_date→admitted_at; discharge_date→discharged_at; ward_id/bed_id translated; status/outcome direct; reason; is_critical←critical; anticipated_discharge_date→expected_discharge_at; create_uid/discharge_user→consultant_id/discharged_by |
| admissions_progressnote | progress_reports | admission_id translated; content→report; create_uid→user_id |
| admissions_task/taskdata | nursing_notes | task descriptions → note text (best effort) |
| admissions_attentionlist/fluidchart/fluidroute | — | no clean target equivalent; fluid entries → `fluid_entries` where mappable |

## Laboratory

| Source | Target | Notes |
| ------ | ------ | ----- |
| lab_patientlab | lab_requests | create_date→created_at; status lowercased; urgent→priority='urgent'; request_note; result_date→specimen/result fields; visit/admission→check_in_id/admission context; lab_id→test_id |
| lab_labresult | lab_results | request_id→lab_request_id; approve_date/user→approved_at/approved_by; abnormal→pathologist_comments flag |
| lab_labresultdata | lab_result_items | template_data_id→lab_template_items; value text; abnormal→item note |
| lab_requestspecimen/receivedspecimen | — | specimen state folded into lab_requests.specimen_received_at |
| lab_labdocument | — | documents not present in dump |

## Pharmacy

| Source | Target | Notes |
| ------ | ------ | ----- |
| pharmacy_patientprescription(+line) | drug_requests | **one drug_request per line**; header visit/admission→check_in_id; drug_id/generic_id translated; dose→dosage; frequency; duration+duration_type→duration+duration_unit; quantity→quantity, fulfilled from status; status mapped pending/partially_fulfilled/done/cancelled; collected_by→notes; **no stock_movements/batches written** — historical dispensing must not touch inventory |
| pharmacy_batch/batchline | drug_batches (reference only) | batch numbers preserved in drug_requests.notes where relevant |

## Procedures / radiology

| Source | Target | Notes |
| ------ | ------ | ----- |
| procedures_patientprocedure | procedure_orders | create_date→created_at/start_time; status; outcome→notes; procedure_id translated; visit→check_in_id; first linked diagnosis→icd_10_id |
| procedures_note | procedure_notes/rich_texts | content preserved |
| radiology_patientscan | radiology_requests | scan_id→radiology_test_id; status; request_note; approve_date→created context; visit→check_in_id |
| radiology_patientscannote | radiology_results.findings | content→findings; attachment path→image; create_uid→user_id |

## Financial (main_bill is authoritative; billing_invoice unused)

| Source | Target | Notes |
| ------ | ------ | ----- |
| main_bill (bill_type=credit) | billings | user_id=**target patients.id** (BillingService convention); service=`{category}:{description}` from main_serviceitem; quantity; amount=value_to_pay else amount; auth_code; is_approved; bill_ref=`FMC-BILL-{id}`; status paid/unpaid from `paid` flag |
| main_bill (bill_type=debit) | payments | resolved to charge via `main_bill_lines_paid_for` (debit→credit); paying_amount=value_paid else |amount|; payment_method = **varchar label** (payment_methods.name — target has no payment_method_id column); paid_by='patient'; user_id=recording staff; bill_ref=`FMC-PAY-{id}`; created_at=date_paid |
| main_bill (bill_type=refund) | refund_requests | amount, status='approved', resolved_at=date_paid; requires wallet row (auto-created per patient) |
| main_bill_lines_paid_for | — | allocation links documented; payments already captured per-bill |
| billing_invoice/invoiceline/refund | invoices/invoice_lines/refund_requests | only 1 invoice / 2 refunds exist — migrated literally where mappable |
| main_insurance + main_plan + main_hmocompany | patients.hmo_plan_id/member_no + hmo_plans | insurance→plan mapping; id_no→member_no; expiration→plan_valid_to |

## Specialty modules

| Source | Target | Decision |
| ------ | ------ | -------- |
| antenatal_enrolment (+gravida, note, package) | antenatal_enrollments/visits/notes | migrate (32 enrolments) |
| consumables_patientconsumable | consumable_requests | 1 row; no stock movements |
| admissions_attentionlist | nursing_notes | no dedicated target table; comment preserved with `[Attention list]` prefix |
| procedures_patientprocedure_diagnoses | procedure_notes | `[Linked diagnosis] {ICD-10 name}` |
| procedures_consent | procedure_notes | `[Consent]` + witness details |
| medicalreport_report | — | master row only, no patient data — skipped |
| labour_* | — | only 6 labour profiles, no delivery records — flag for review, not auto-mapped |
| dialysis_*/dental/ent/vaccine/wellness | — | 0 live patient records — skip |
| store_requisition | — | procurement, not patient clinical — skip |
| *_historical* snapshot tables | — | audit duplicates of live tables (verified) — not re-imported |

## Cross-cutting rules

- **Dates**: `timestamp with time zone` → target `timestamp`/`date` as-is
  (app timezone); `date` → `date`. Historical `created_at` preserved.
- **Statuses**: lowercased source statuses kept verbatim where target column
  is free-text; enum columns mapped explicitly (documented per module).
- **Users**: source `create_uid_id`/`create_uid`/`create_user_id`/etc.
  (auth_user ids) → target `users.id` via staff mapping; unresolved →
  `RecordResolver::fallbackUserId()` (`FMC_MIGRATION_USER_ID` env or lowest
  `users.id`). Rows migrated before the staff step ran were repaired
  afterwards by `php artisan fmc:repair-authors`.
- **Unmapped source fields** are never silently dropped: notable ones are
  listed above and the full column inventory is in
  `source-database-inventory.md`.
