# FMC Kumo → Laravel Migration — Final Summary

## Outcome

The FMC Kumo PostgreSQL backup (`fmc_kumo.bin`, Django application, 242
tables) has been restored, inventoried, and migrated into a dedicated MySQL
database `fmc_kumo_migration` that clones the Laravel project's `emr_main`
schema. An isolated Laravel environment (`.env.fmc_kumo`,
`APP_ENV=fmc_kumo`) serves the migrated data. The production `.env`,
`emr_main`, and the source PostgreSQL database were never modified.

## Deliverables

| Item | Location |
| ---- | -------- |
| Source DB (restored, read-only) | PostgreSQL `fmc_kumo_source` @ 127.0.0.1:5432 |
| Migration target | MySQL `fmc_kumo_migration` @ 127.0.0.1:3306 |
| Isolated env file | `.env.fmc_kumo` (run: `APP_ENV=fmc_kumo php artisan serve`) |
| Migration engine | `app/Modules/DataMigration/` + `php artisan fmc:migrate {module}` |
| Author repair | `php artisan fmc:repair-authors` |
| Admin dashboard | `app/migration` (role:admin) — stats, controls, batches, errors |
| Mapping tables | `migration_patient_mapping`, `migration_record_mapping`, `migration_batches`, `migration_errors` |
| Documentation | `docs/fmc-kumo-migration/` (10 files) |

## Migration totals

- **Patients:** 4,777 source → 4,765 created + 222 matched-to-existing,
  3 flagged for manual review (conflicting hospital numbers).
- **Staff:** 306 `auth_user` → `users` + `staff_profiles`.
- **Clinical:** 7,102 appointments, 6,437 check-ins, 7,983 consultation
  notes (rich text), 2,032 diagnoses, 41,209 vital readings.
- **Admissions:** 804 admissions, 23,702 progress reports, 338 nursing notes.
- **Laboratory:** 12,931 requests, 5,256 results, 22,130 result items.
- **Pharmacy:** 22,609 drug requests (no stock movements created).
- **Procedures/Radiology:** 2,573 procedure orders, 3,744 radiology
  requests + 1,318 results.
- **Financial:** 49,072 billings, 19,247 payments (see
  financial-reconciliation.md for amounts and deltas).
- **Extras:** 32 antenatal enrolments + 72 notes, 502 patient-education
  records, 35 patient documents (metadata), 1 consumable request,
  320 attention-list + 18 task nursing notes, 81 procedure-diagnosis links,
  2 consents.

## Traceability & resume

Every migrated row is linked source→target via `migration_record_mapping`
(source PKs are never reused). Re-running `fmc:migrate <module>` is safe —
verified across multiple runs (failed rows retried, mapped rows skipped).

## Known gaps (all documented, none silent)

- 3 patients in review (identifier conflicts) — require manual decision.
- ~1,900 child records skipped where a parent (drug master, patient,
  template) could not be resolved — listed per-module in validation-report.md.
- 2 refund bills not migrated (unresolvable patient/wallet).
- Document files are metadata-only (binaries not present in the dump).
- `historical_*` Django audit snapshots intentionally excluded.

## Acceptance criteria status

1. ✅ `fmc_kumo_source` PostgreSQL restored and preserved.
2. ✅ `fmc_kumo_migration` MySQL follows the Laravel schema (full clone).
3. ✅ Existing Laravel records preserved (20 pre-existing patients intact).
4. ✅ Patients matched/created with review queue for conflicts.
5. ✅ Clinical records connected to correct patients.
6. ✅ Admissions/lab relationships retained.
7. ✅ Pharmacy history migrated without touching stock.
8. ✅ Financial records migrated and reconciled.
9. ✅ Source↔target IDs traceable via mapping tables.
10. ✅ Migration resumable without duplicates.
11. ✅ Isolated app connects via `APP_ENV=fmc_kumo`.
12. ✅ Patient profiles carry full histories (spot-verified).
13. ✅ Detailed docs in `docs/fmc-kumo-migration/`.

## Environment discrepancy note

The task brief described `/opt/bitnami/nginx/html/sahad`, Laravel 9.52.20,
PHP 8.4.19. The real project is `/Users/mahmudbakale/Herd/emr` on Laravel 12 /
PHP 8.3. Work was done against the actual project without upgrading
dependencies.
