# FMC Kumo Migration — Environment Setup

## Actual environment (differs from task brief)

| Item | Task brief | Actual |
| ---- | ---------- | ------ |
| Laravel project | `/opt/bitnami/nginx/html/sahad`, Laravel 9.52.20, PHP 8.4.19 | `/Users/mahmudbakale/Herd/emr`, **Laravel 12**, PHP 8.3.37 (Herd, macOS arm64) |
| Source dump | `fmc_kumo.bin` + metadata | Present in project root and `~/Downloads` (identical copies) |
| Source DB | PostgreSQL 14.24 dump | Restored into **PostgreSQL 18** (Postgres.app) as `fmc_kumo_source` |
| Target DB | MySQL `fmc_kumo_migration` | MySQL 8.0.44 (`/usr/local/mysql-8.0.44-macos15-arm64`), cloned from `emr_main` |

The dump is a **PostgreSQL Custom Format** archive created by `pg_dump` 14.24
(Django `dbbackup` connector, `django.db.backends.postgresql_psycopg2`).
`pg_restore --list` reports 2,521 TOC entries, gzip compression, 242 public tables.

## Databases created

### `fmc_kumo_source` (PostgreSQL, Postgres.app @ 127.0.0.1:5432)

```bash
createdb -h 127.0.0.1 -U $USER fmc_kumo_source
pg_restore -h 127.0.0.1 -U $USER -d fmc_kumo_source \
    --no-owner --no-privileges -j 4 fmc_kumo.bin
```

Restore completed with exit 0 and no errors. Read-only source — never modify.

Local Postgres.app auth: user = macOS username (`mahmudbakale`), trust on localhost.
For artisan commands pass `FMC_PG_USERNAME=mahmudbakale`.

### `fmc_kumo_migration` (MySQL 8 @ 127.0.0.1:3306)

Full clone of the live application database `emr_main` (150 tables, ~9 MB,
including its 20 existing dev patients — preserved, not overwritten):

```bash
mysqldump -h127.0.0.1 -uroot -p emr_main --single-transaction --routines --triggers > /tmp/emr_main_dump.sql
mysql -h127.0.0.1 -uroot -p -e "CREATE DATABASE fmc_kumo_migration CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -h127.0.0.1 -uroot -p fmc_kumo_migration < /tmp/emr_main_dump.sql
```

## Laravel DB connections (config/database.php)

Two additive connections were added; the default `mysql` connection and `.env`
are untouched:

- `fmc_source` — pgsql → `fmc_kumo_source` (env: `FMC_PG_*`)
- `fmc_target` — mysql → `fmc_kumo_migration` (env: `FMC_MYSQL_*`, falls back to `DB_*`)

## Running the migration tooling

```bash
cd /Users/mahmudbakale/Herd/emr
export FMC_PG_USERNAME=mahmudbakale   # Postgres.app local user

php artisan fmc:migrate patients --dry-run --limit=100   # preview
php artisan fmc:migrate patients --limit=10              # pilot
php artisan fmc:migrate patients                         # full run
php artisan fmc:migrate patients --status                # source/target counts
php artisan fmc:migrate patients --after-id=5000         # resume
```

Mapping/bookkeeping tables live **inside `fmc_kumo_migration`** (created by
`MigrationSchema::ensure()`, not by app migrations):
`migration_patient_mapping`, `migration_record_mapping`,
`migration_batches`, `migration_errors`.

## Isolated application

To point an isolated copy of the app at the migrated data, copy `.env` to
`.env.fmc` (or a separate project copy) and set:

```
DB_DATABASE=fmc_kumo_migration
```

The production `.env` (`DB_DATABASE=emr_main`) is never modified by the tooling.
