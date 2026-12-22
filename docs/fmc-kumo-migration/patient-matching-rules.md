# Patient Matching Rules

Source: `main_patient` (+ `main_contact` for phones) in `fmc_kumo_source`.
Target: `patients` + `users` in `fmc_kumo_migration`.

Implemented in `App\Modules\DataMigration\Services\PatientMatchingService`.

## Priority order

1. **Hospital/folder number + identity corroboration**
   - Candidates: `folder_number`, `system_id` (e.g. `CID000002`) vs target
     `patients.hospital_no`.
   - A number match alone is **not trusted**: FMC folder numbers overlap the
     target's `0001`–`0020` dev numbering by coincidence. The match is only
     accepted when name tokens (≥2 shared) **or** date of birth also agree →
     `hospital_no+identity`, confidence `high`.
   - Number match without corroboration → `hospital_no_conflict`, confidence
     `low` → status `review`, never auto-merged.

2. **Phone + identity**
   - Source phone from first `main_contact` row (ordered by id).
   - Compared against target `patients.phone` (raw and digits-only).
   - phone + name + DOB → `high`; phone + one of name/DOB → `medium`.

3. **Name + DOB** (no phone)
   - DOB equality + ≥2 shared name tokens → `medium`.

4. **No match** → new patient created (`match_method=created`).

Never merge on name similarity alone. Ambiguous/conflicting records are
written to `migration_patient_mapping` with `status='review'` for manual
resolution — they are not silently dropped or merged.

## Creation rules for new patients

- A `users` row is created first (required by `patients.user_id`):
  firstname/lastname from source names, phone, generated unique email
  (`patient-{id}@fmc-kumo.migrated` when source email absent), random password,
  `preferred_branch_id` = first target branch.
- `patients` row: names split across user/patient tables, `hospital_no` =
  `folder_number` else `system_id` else `FMC-{id}`; gender normalized
  `m/f → Male/Female`; religion resolved by name into `religions`;
  state/LGA names resolved via `main_state`/`main_lga`; `branch_id` = Main;
  `created_at` preserved from `date_registered`.
- Source `deceased`, `temp_balance`, `blood_group_id`, `genotype_id` have no
  direct target columns — preserved via `migration_patient_mapping` linkage
  and documented in schema-mapping.md.

## Idempotency / resume

- `migration_patient_mapping` has `UNIQUE(source_system, source_patient_id)`;
  already-mapped source ids are skipped on re-run.
- `--after-id=` resumes keyset pagination from a source id.
- `migration_record_mapping` has
  `UNIQUE(source_system, source_table, source_record_id)` for child records.
