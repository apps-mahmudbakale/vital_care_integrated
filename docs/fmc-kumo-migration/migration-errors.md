# Migration Errors & Resolutions

All errors are logged to `migration_errors` (target DB) with batch, module,
source table/record and message. Final state after fixes: **0 unresolved
failures** across all modules.

## Error catalog

| # | Module | Count | Error | Resolution |
| - | ------ | ----- | ----- | ---------- |
| 1 | visits (first run) | 6,440 | `main_patientvisit` has no `patient_id`; patient resolved via `appointment_id` | Fixed resolver chain; re-run: 6,437 ok / 3 skipped |
| 2 | visits.notes (first run) | 957 | `rich_texts` duplicate key `(field, record_type, record_id)` — multiple notes per check-in+type | Notes merged per check-in+field; re-run: 7,983 ok / 4 skipped / 0 failed |
| 3 | clinical (first run) | 43,241 | `Column 'user_id' cannot be null` on `vital_readings` / `diagnoses` | `RecordResolver::userId()` fallback added; re-run: 43,241 ok / 0 failed |
| 4 | reference | 1 | `main_staff` has no `id` column (PK = `user_ptr_id`) | Lookup by `user_ptr_id`; re-run: 306 staff ok |
| 5 | reference | 4 | `Undefined variable $srcTable` in `simpleLookup` | Added missing `use` binding; re-run: departments 18, appointment_types 5, clinics 16, payment_methods 4 |
| 6 | reference | 1 | `drugs.status` integer column received `'active'` | Cast to int; also fixed NOT NULL `drug_category_id` (derived via generic→category) and `date_joined` timestamptz |
| 7 | financial (first run) | 19,247 | `Unknown column 'payment_method_id'` on `payments` | Target stores varchar `payment_method` label; resolved method names, `paid_by='patient'`, `user_id`=recording staff; re-run: 19,247 ok |
| 8 | financial (second run) | 19,260 | `Undefined variable $paymentMethodNames` (closure `use` list) | Fixed binding; third run clean |
| 9 | extras (first run) | 18 | `rich_texts` duplicate key for `patient_education` | Append-to-existing-row strategy; re-run: 18 ok |

## Skipped records (not errors — documented reasons)

| Module | Skipped | Reason |
| ------ | ------- | ------ |
| patients | 12 total (3 in review state) | hospital_no conflicts / ambiguous matches → `migration_patient_mapping.status='review'` |
| visits | 3 appointments, 3 check-ins, 4 notes | patient/parent record unmapped or review status |
| clinical | 35 | unmapped patients or unmappable vital types |
| admissions | 43 | child records whose admission/patient is unmapped |
| laboratory | 15 | tests without a migrated template/test reference |
| pharmacy | 1,838 | prescription lines whose drug+generic masters or header patient are unmapped |
| procedures | 1 | procedure without mapped patient |
| financial | 59 | bills for review-status patients; 2 refund bills skipped (wallet/patient unresolved) |
| extras | 73 | education/documents/consumables for unmapped patients or parents |

## Residual notes

- `migration_errors` retains the full historical error log (including the
  pre-fix failures) for audit; `migration_batches` shows each run's tally.
- **Staff authorship (resolved):** clinical/admission/lab/pharmacy records
  were migrated before the staff reference step had run, so author columns
  initially held the fallback user. `php artisan fmc:repair-authors` was run
  afterwards and re-resolved every staff-derived column (`user_id`,
  `consultant_id`, `discharged_by`, `approved_by`, `created_by`) through the
  `auth_user → users` mapping: ~118k columns repaired. Verified: e.g.
  `progress_reports` now spans 141 distinct staff users, `vital_readings` 120.
- Source tables with zero rows (`main_patientallergy`) produced zero targets —
  expected, not an error.
