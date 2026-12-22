# Validation Report

Validation performed against `fmc_kumo_migration` (MySQL) after all modules
completed, plus source-vs-target reconciliation queries.

## Record counts (source → migrated)

| Domain | Source | Target | Δ | Explanation |
| ------ | ------ | ------ | - | ----------- |
| Patients | 4,777 | 4,765 created + 222 matched | 12 | 3 in review (hospital_no conflicts), rest duplicate/unmappable |
| Appointments | 7,105 | 7,102 | 3 | unmapped patients |
| Check-ins (visits) | 6,440 | 6,437 | 3 | parent appointment unmapped |
| Consultation notes | 7,987 | 7,983 source ids → rich_texts/progress_reports | 4 | orphaned visit/admission links |
| Diagnoses | 2,034 | 2,032 | 2 | unmapped patients |
| Vital readings | 41,242 | 41,209 | 33 | unmapped vital types/patients |
| Allergies | 0 | 0 | 0 | source table empty |
| Admissions | 805 | 804 | 1 | unmapped patient |
| Progress reports | 23,702 + notes | 23,702 | 0 | — |
| Nursing notes | 320 attention + 18 task | 338 | — | attention list folded in |
| Lab requests | 12,936 | 12,931 | 5 | unmapped tests/patients |
| Lab results | 5,261 | 5,256 | 5 | parent request unmapped |
| Lab result items | 22,135 | 22,130 | 5 | parent result unmapped |
| Prescription lines | 24,447 | 22,609 | 1,838 | drug/generic master or header unmapped |
| Procedures | 2,574 | 2,573 | 1 | unmapped patient |
| Radiology scans | 3,744 | 3,744 requests + 1,318 results | 0 | — |
| Bills → billings | 49,116 credit | 49,072 | 44 | unmapped patients |
| Bills → payments | 19,260 debit | 19,247 | 13 | unattributable payments |
| Bills → refunds | 2 | 0 | 2 | flagged for review |
| Antenatal | 32 enrolments + 72 notes | 32 + 72 | 0 | — |
| Patient education | 502 | 502 rich_texts | 0 | merged per check-in field |
| Patient documents | 35 | 35 (metadata) | 0 | files not in dump |
| Staff | 306 auth_user | 306 users + staff_profiles | 0 | — |

## Relationship verification (spot checks)

Sample patient `CID001818` (target `patients.id=1777`):

- 17 check-ins, 6 diagnoses, 28 vital readings, 13 lab requests,
  17 drug requests, 5 radiology requests, 54 billings, 33 rich-text notes —
  all correctly attributed to the patient.
- 30 payments resolve `payments.billing_id → billings.id → billings.user_id`
  back to the same patient; `payment_method='Cash'` labels resolved.

## Authorship verification

After `fmc:repair-authors`: `progress_reports` spans 141 distinct staff
users, `vital_readings` 120, `diagnoses` 29, `lab_requests` 52 — historical
authorship preserved (previously all rows held the fallback admin user).

## Financial verification

See `financial-reconciliation.md`. Headline: paid charges 37,440/37,469 rows
(−0.08%), payments 19,247/19,260 (−0.07%); all deltas traced to unmapped
patients or broken source links — no silent loss.

## Isolation verification

- `APP_ENV=fmc_kumo php artisan tinker` → `app()->environment()='fmc_kumo'`,
  `DB_DATABASE=fmc_kumo_migration`, `patients` count 4,572.
- Production `.env` untouched; `emr_main` was only read (clone source), never written.
- `fmc_kumo_source` (PostgreSQL) is read-only for extraction; never modified.

## Known limitations

- 3 patients in `review` status (conflicting hospital numbers) — not merged.
- ~1,838 prescription lines skipped (unmapped drug masters).
- 44 credit bills / 13 debit bills / 2 refunds skipped — unmapped patients.
- Rich-text clinical notes are merged per check-in+field (source granularity
  preserved in `migration_record_mapping`).
- `historical_*` Django snapshot tables intentionally not imported (audit
  duplicates of live tables).
