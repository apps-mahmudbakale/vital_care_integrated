# Migration Execution Report

Executed on the local macOS environment (`/Users/mahmudbakale/Herd/emr`, Laravel 12 / PHP 8.3).

> **Environment discrepancy:** the task brief referenced `/opt/bitnami/nginx/html/sahad`
> and Laravel 9.52.20 / PHP 8.4.19. The actual project is the Herd Laravel 12 app at
> `/Users/mahmudbakale/Herd/emr` (PHP 8.3). All work was performed against the real
> project; dependencies were not upgraded.

## Command

All modules run through the artisan command (idempotent, resumable via
`migration_record_mappings`):

```
FMC_PG_USERNAME=mahmudbakale php artisan fmc:migrate <module> [--only=step] [--limit=N] [--chunk=N]
```

`FMC_PG_USERNAME` supplies the PostgreSQL role for the `fmc_source` connection
(configured via env vars in `config/database.php`; no credentials in code).

## Execution order and results

| # | Module | Source → Target | Processed | Success | Skipped | Failed |
| - | ------ | --------------- | --------- | ------- | ------- | ------ |
| 1 | reference | lookups, ICD-10, staff, wards/beds, drugs, procedures, radiology, lab, HMO | 96,952 + fixes | 96,330 + 1,258 | 622 | 6 → 0 |
| 2 | patients | main_patient → patients+users | 4,777 | 4,765 | 12 (3 review) | 0 |
| 3 | visits | appointments, check_ins, consultation notes | 7,105 / 6,440 / 7,987 | 7,102 / 6,437 / 7,983 | 3 / 3 / 4 | 0 |
| 4 | clinical | diagnoses, vitals, allergies | 43,276 | 43,241 | 35 | 0 |
| 5 | admissions | admissions, progress notes, nursing notes | 24,567 | 24,524 | 43 | 0 |
| 6 | laboratory | requests, results, result items | 40,332 | 40,317 | 15 | 0 |
| 7 | pharmacy | prescription lines → drug_requests | 24,447 | 22,609 | 1,838 | 0 |
| 8 | procedures | patient procedures | 2,574 | 2,573 | 1 | 0 |
| 9 | radiology | scans + notes | 5,062 | 5,062 | 0 | 0 |
| 10 | financial | bills → billings/payments/refunds | 68,378 | 68,319 | 59 | 0 |
| 11 | extras | antenatal, education, documents, consumables, attention list, procedure dx/consent | 1,045 | 972 | 73 | 0 |

## Issues found and fixed during execution

1. **`main_patientvisit` has no `patient_id`** — patient is resolved through
   `appointment_id → main_appointment.patient_id`. Fixed in `VisitMigrator`.
2. **PostgreSQL `timestamptz` strings** (`2025-11-14 00:00:00+01`) broke MySQL
   datetime columns — centralised in `SourceTime::dt()` and applied to all migrators.
3. **`pluck('id','name')` returns `[name => id]`** — a `keys()->first()` bug passed
   the branch *name* as `preferred_branch_id`; fixed.
4. **`rich_texts` unique key** `(field, record_type, record_id)` — multiple
   consultation notes / education records per check-in collided. Notes are now
   merged per check-in+field; education appends to the existing row.
5. **`user_id` NOT NULL** on nearly all clinical target tables — unmapped source
   authors now fall back to `RecordResolver::fallbackUserId()`
   (`FMC_MIGRATION_USER_ID` env override, default lowest `users.id`).
6. **Reference step failures** (see migration-errors.md):
   - `simpleLookup` closure missed `$srcTable` in `use` → departments,
     appointment_types, clinics, payment_methods failed; fixed and re-run.
   - `main_staff` PK is `user_ptr_id` (multi-table inheritance), not `id` →
     staff step failed; fixed, 306 staff users + profiles created.
   - `drugs.status` is `tinyint(1)` not a string; `drug_category_id` is NOT NULL
     and derived via generic → category; fixed.
   - `auth_user.date_joined` timestamptz → wrapped in `SourceTime::dt()`.
7. **`payments` has no `payment_method_id` column** — it stores a varchar label;
   method names are now resolved and `paid_by='patient'`, `user_id`=recording staff.

## Intentionally not migrated

- `historical_*` snapshot tables (e.g. `lab_historicalpatientlab`,
  `pharmacy_historicalpatientprescriptionline`): verified audit duplicates —
  every historical id exists in the corresponding live table. Not re-imported.
- `medicalreport_report` (1 master row, no patient data), `main_patient` fields
  with no target column (deceased flag, temp_balance, blood_group, genotype,
  dob_is_approximate) — preserved via source linkage in mapping tables.
- Document binary files — only metadata migrated (`file_path` keeps the source
  path reference).
- Django auth/group/permission tables, content types, sessions, admin log.

## Resume / idempotency

Every inserted row is recorded in `migration_record_mapping`
(`source_table + source_record_id → target_table + target_record_id`).
Re-running any module skips already-mapped records — verified by the second
financial run (49,118 skipped, only the 19,247 failed payments retried).
