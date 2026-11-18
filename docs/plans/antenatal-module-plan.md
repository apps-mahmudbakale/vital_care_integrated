# Antenatal Module — Study & Implementation Plan

Study of the `cynox_health` (Django) antenatal module and a staged plan to build the equivalent
capability in this Laravel 12 / Livewire 3 EMR.

Status: **plan agreed — no application code changed by this study**.

Confirmed decisions (owner, 2026-11-18):
- First release = **core workflow**: enrolment profile + 5-step visit wizard + package billing/coverage.
  Settings, reports/exports and the labour link are deferred (Phases 5–6).
- Visits = **structured `AntenatalVisit`** encounter records with exam fields and linked orders
  (an improvement on Cynox's plain `Note`).
- Identity repair = **Phase 1, additive**: introduce `patient_id` with backfill, keep `user_id`
  temporarily until the billing work is merged.

Related in-flight work: the billing/HMO overhaul currently uncommitted in the working tree
(`2026_11_17_*`, `2026_11_18_*` migrations, `BillingService`, `ServiceRequestHandler`, etc.).
This plan deliberately avoids colliding with it and calls out the coordination points.

---

## 1. How `cynox_health` implements antenatal

### 1.1 Shape of the module

```
Django URL  →  function-based view  →  ModelForm / formset  →  model.save()  →  JSON response
                                                                  │
                                                    side effects in save(): Bill, Queue
             →  Django template (full page or AJAX fragment)  ←  context
```

Key characteristic: **antenatal is a clinic enrolment ("instance"), not a visit table**.
An `Enrolment` is the container; a `Note` is the de-facto visit surrogate; investigations and
diagnoses are rows in *other apps'* tables that carry a nullable `antenatal` FK. Delivery/labour
lives in a separate app that links back to the enrolment.

Source files studied:

| Concern | File |
|---|---|
| Models / business rules | `cynox_health/antenatal/models.py` (116 lines) |
| Forms / crispy layouts | `cynox_health/antenatal/forms.py` (110 lines) |
| All 18 views / workflow | `cynox_health/antenatal/views.py` (402 lines) |
| Module routes | `cynox_health/antenatal/urls.py` |
| Config routes | `cynox_health/antenatal/config_urls.py` |
| Templates (22) | `cynox_health/templates/antenatal/**` |
| Billing coverage rule | `cynox_health/main/models.py` (`Bill.save()`, ~1322–1495) |
| Check-in redirect | `cynox_health/main/views.py` (~619–641) |
| Labour link | `cynox_health/labour/models.py` (~174–200), `forms.py` (~80–114) |
| Feature flag / menus | `cynox_health/Enviro/urls.py` (~208–241), `main/views.py` (~347–354) |
| Seed data | `cynox_health/fixtures.json` (gravida/parity, 12 rows each) |

### 1.2 Data model (verbatim field inventory)

`PREGNANCIES = [('1','Single'), ('2','Twins'), ('3','Triplets'), ('4','Quadruplets'), ('>4','Other')]`

| Model | Fields |
|---|---|
| `Gravida` | `name` (CharField 100) — 12 seeded labels: `Primi gravida (G1)` … `Twelvth gravida (G12)` |
| `Parity` | `name` (CharField 100) — 12 seeded labels: `Zero (P0)` … `Eleventh para (P11)` |
| `Package` | `name`; generic relation to `ServiceItem`; `default_price` = cash-plan tariff |
| `PackageItem` | `package` FK, `service` FK → `main.ServiceItem`, `quantity` (positive small int, default 1) |
| `Enrolment` | `patient` FK, `create_date`, `create_uid` (staff), `indication`, `lmp_date`, `edd_date`, `gravida` FK, `parity` FK, `alive` (0), `abortions` ("Miscarriage(s)", 0), `current_pregnancy` (choices), `package` FK, `active` (true), `close_date`, `close_user` |
| `Note` | `antenatal` FK, `create_date`, `create_uid`, `complaint` (HTML), `plan` (HTML) |

Computed properties on `Enrolment`:

- `edd` = `lmp_date + 280 days` (the stored `edd_date` column is **never written** — dead field).
- `ga` = weekly-boundary count from LMP to today, minus one → string `"N wks"`.
- `save()` on first insert: injects `create_uid` from request-global staff, **creates a Bill** for
  the package's `ServiceItem` with `patientantenatal=self`.

`PackageForm.save()` creates a `ServiceItem` (category `antenatal`) and a cash-plan
`ServiceItemCost`; editing updates that price. `EnrolmentForm` restricts the patient select to
females via AJAX select2; all IDs shown in templates are AES-encrypted (`|encrypt`).

### 1.3 Process / workflow, template by template

| Cynox template | Purpose | Workflow step |
|---|---|---|
| `antenatal/index.html` | Landing page; two lazy-loaded tabs (Active / Closed) + "New Enrolment" modal. Tab choice persisted in `localStorage`. | Entry |
| `antenatal/enrolments.html` | Filterable list (patient select2, gender=f); table + pagination; "Open Instance", "Conclude Enrolment". | Entry |
| `antenatal/new-enrolment.html` | Crispy `EnrolmentForm` in modal; AJAX POST → JSON redirect to profile. | Enrol |
| `antenatal/antenatal-profile.html` | **Central workspace.** Header badges: LMP, EDD, GA, billing plan, patient photo. Action menu: Conclude, Edit Details, History, Schedule Appointment, Main Profile. Tabs: Notes, Vital Signs, Diagnoses, Lab Requests, Drug Prescriptions, Imaging, Bills. | Everything |
| `antenatal-enrolment-details.html` | Read-only modal of enrolment fields + "Edit Details". | Review |
| `antenatal-notes.html` | Notes list; "Record Note" opens full-screen wizard modal (only when `active`). | Visits |
| `antenatal-notes-add.html` (903 lines) | **5-step `bs-stepper` wizard**, Parsley group validation, Summernote rich text, dynamic formsets with AJAX select2: (1) Complaint + document template picker, (2) ICD-10 diagnoses, (3) Lab + Imaging orders with fulfilment location, (4) Plan, (5) Drug prescription with fulfilment pharmacy. Serializes all formsets + Summernote HTML to one POST. | Visit charting |
| `antenatal-note-details.html` | Note detail modal; **lists related records from the whole enrolment, not the individual note** (known limitation). | Review |
| `enrolment-history.html` | All enrolments for the patient. | Review |
| `config/index.html` | Server-side sub-views (`{% view %}` tag) for Locations + Packages; DataTables AJAX. | Config |
| `config/packages*.html`, `config/locations*.html` | Package with dynamic "Covered Services" formset (service + quantity); antenatal service points. | Config |
| `config/categories/specimens/templates/labs*.html` | Dead copies of lab config; commented out. | Ignore |

### 1.4 Cross-module integration (the "process" that matters)

1. **Check-in routing:** a queue item whose clinic route is `antenatal` looks up the patient's
   active `Enrolment`; if none → error "Patient is not enrolled into the Antenatal Clinic";
   otherwise redirect into the antenatal profile.
2. **Package billing:** on enrolment, a `Bill` is created automatically. Later, `Bill.save()`
   zero-rates/discounts any bill whose `service` is one of the active enrolment's
   `PackageItem.service`s — this is the coverage mechanism.
3. **Orders from the wizard:** `PatientLab`, `PatientScan`, `PatientPrescription(+Line)` each
   accept a nullable `antenatal` FK, derive `patient` from it, and create their own `Bill` and
   `Queue(group=lab|radiology|pharmacy)` rows in `save()`. Diagnoses carry `antenatal` too.
4. **Warehouse/programme:** `main._bill_package_items()` explicitly skips antenatal packages when
   auto-ordering package services (they are handled by the enrolment flow instead).
5. **Labour/delivery:** `labour.RiskAssessment.antenatal_profile` + `parity` FKs; its form limits
   the selection to the patient's active enrolment, and template JS fetches
   `/api/v1/antenatal-enrolment/<id>/` to auto-fill parity/alive/abortions.
6. **Feature flag:** module URLs and menu tile only exist when `antenatal` is in
   `Setting.get_solo().enabled_specialty_apps`. Permissions are OR-gated at the view
   (doctor OR nursing OR front-desk); config requires `can_access_config`.
7. **Audit:** `simple_history.register()` on Package, PackageItem, Enrolment.

### 1.5 Do **not** copy these Cynox defects

- `instance.status = 'concluded'` in `antenatal_instance_notes_add` — `Enrolment` has no `status`
  field (no-op); real closure is `active=False` + `close_date` + `close_user`.
- Manual `transaction.set_autocommit(False)` with only `OperationalError` caught — use a real
  transaction wrapper.
- Unprotected views (`patient_antenatal_history`, several config views).
- Note-detail modal lists enrolment-wide related records under a single note; no note-scoping.
- Plain HTML stored/rendered `|safe` with no sanitisation; AES-encrypted ID used without decrypt
  in the history URL.
- `'ANC-' + time()`-style bill refs are absent here but the same collision risk exists in EMR —
  use a unique generator.

---

## 2. Current state of our EMR

### 2.1 What already exists

| Layer | Files | State |
|---|---|---|
| Migration | `2025_12_20_131242_create_antenatal_packages_table.php`; `2026_02_18_100000/100001`; `2026_02_26_103637/120836`; `2026_03_19_200014/200016` | 4 tables exist; SQLite has **0 rows** in all four |
| Models | `AntenatalPackage`, `AntenatalPackageItem` (morphTo), `AntenatalEnrollment`, `AntenatalNote` | Package/item management implemented; clinical model is minimal |
| Controller | `AntenatalEnrollmentController` | Only `index()` + `show()`; other `Route::resource` actions are undefined |
| Routes | `routes/web.php:77` resource; `:238` settings page | No antenatal permission middleware; settings gated by `read-settings` |
| Livewire | `Patients/AntenatalProfile`, `Patients/AntenatalNotes`; `Settings/Antenatal/AntenatalPackageManager`, `AntenatalPackageItemManager` | Enrolment + free-text notes + package config |
| Views | `resources/views/antenatal/{index,show}.blade.php`, `livewire/patients/antenatal-*.blade.php`, `livewire/settings/antenatal/*`, `settings/antenatal/index.blade.php` | Package/usage UI exists; no clinical ANC UI |
| Service | `app/Services/AntenatalService.php::checkCoverage()` | Written but **never called**; missing `use App\Models\Drug` → fatal if used for pharmacy |
| Permissions | `read/create/update/delete-antenatal` seeded in `RolesAndPermissionsSeeder.php:53` | Only sidebar uses `read-antenatal` |
| Feature flag | none | Dental/ophthalmology have flags; antenatal does not |

Existing schema (exact):

```
antenatal_packages(id, name, price, description, status, timestamps)
antenatal_package_items(id, antenatal_package_id, itemable_id, itemable_type, limit, timestamps)
antenatal_enrollments(id, user_id→users, antenatal_package_id, bill_ref, lmp, gravida, parity,
                      current_pregnancy, alive, miscarriage, indication, start_date,
                      is_active, completed_at, branch_id NOT NULL, timestamps)
antenatal_notes(id, antenatal_enrollment_id, user_id, note, timestamps)
```

### 2.2 Gaps versus Cynox

No visits/encounters; no EDD/GA; no fundal height / FHR / presentation / maternal observations;
no diagnosis/order integration; no risk assessment; no closure action (`completed_at` unused);
no package coverage applied at order time; no ANC report; no feature flag; no tests; no
server-side authorisation; broken/undefined resource actions.

### 2.3 Structural risks to resolve

1. **Patient identity (critical, systemic).** `user_id` on `antenatal_enrollments` is an FK to
   `users.id`, but `AntenatalEnrollment::patient()` / `Patient::antenatalEnrollments()` /
   `AntenatalProfile::enroll()` all write/read a **Patient** id there. The same convention exists
   for `Billing.user_id`, `Diagnosis.user_id` is an author id, etc. Registration creates `User`
   then `Patient` (`PatientController.php:133,149`), so IDs are not guaranteed equal. Tables are
   currently empty, so a fix is cheap now — but any fix must be coordinated with the in-flight
   billing work. Introduce `patient_id` (real FK to `patients`) and keep `user_id` only as a
   transition column; never add new code that relies on the old convention.
2. **In-flight billing changes** (`git status` shows ~50 modified/untracked files, including
   `BillingService`, `ServiceRequestHandler`, `Invoice*`, new migrations) are actively changing
   how charges are created. Do not fork/bypass them: Phase 4 must start only after that work is
   committed or clearly frozen.
3. **Broken legacy references:** `app/Services/BillingService.php:6` and
   `BillingController.php:5,65` reference non-existent `App\Models\Antenatal`; must be cleaned
   during the billing integration phase.
4. `VitalReading::$fillable` omits `check_in_id`, although `CheckInController::storeCharting()`
   writes it — fix before reusing that code for ANC vitals.
5. Note deletion is not scoped to the current enrolment and checks `hasRole('Admin')` while roles
   are seeded as `admin`/`super-admin`.

### 2.4 Patterns to follow in this codebase

- `App\Traits\BranchAware` + `BranchScope` (auto `branch_id` from session, super-admin bypass).
- `DentalRecord` / `OphthalmologyRecord` (both with SoftDeletes) and `DialysisSession`
  (encounter-style, no SoftDeletes) — templates for a clinical encounter model
  (`patient_id`, `branch_id`, `user_id`, controller validation).
- `CheckInController::storeCharting()` — existing persistence for vitals, ICD-10 diagnoses, lab /
  radiology requests (via `ServiceRequestHandler`) and drug requests; the wizard should reuse
  this logic rather than duplicate it.
- `resources/views/checkins/complaint.blade.php` — existing rich-text + dynamic repeater UI.
- `ReportController::exportRevenue()` (streamed CSV) and `app/Exports/ServiceItemCostExport.php`
  (Maatwebsite Excel) — export patterns.
- Settings pages: Blade landing page + Livewire manager component under `livewire/settings/*`.
- Feature flags live in `SystemSettings` / `BranchSettings`; permissions are Spatie verbs.

---

## 3. Target design in our EMR

### 3.1 Guiding principles

1. **Adapt, don't transliterate.** Keep Cynox's information model and five-step clinical process,
   but express it with EMR models, billing and UI conventions.
2. **Enrolment = episode; Visit = encounter.** Fix the main weakness of the Django module by
   making each charted note a real `AntenatalVisit` record that owns its clinical fields and
   related orders; keep `AntenatalNote` as the rich-text narrative.
3. **One billing path.** Every charge goes through `BillingService`; packages and their items are
   `ServiceItem`s with plan tariffs so co-pay/insurance rules apply automatically.
4. **Correct identity from day one.** New tables use `patient_id` → `patients.id`; `user_id`
   means the authenticated staff author (except in legacy tables during transition).
5. **Small, reversible migrations** that do not fight the in-flight billing work.

### 3.2 Data model proposal

```
Patient ──< AntenatalEnrollment (episode) ──< AntenatalVisit (encounter) ──< AntenatalNote (optional)
     │              │                            │
     │              ├── AntenatalPackage ──< AntenatalPackageItem (morphTo service)
     │              ├── Billing (package charge + per-service charges)
     │              └── diagnoses / lab_requests / radiology_requests / drug_requests
     │                        (nullable antenatal_enrollment_id + antenatal_visit_id)
     └── AntenatalClosure audit (or columns on enrollment)
```

**`antenatal_enrollments` — amend (transition migration):**

| Add | Purpose |
|---|---|
| `patient_id` unsigned bigint FK → `patients`, nullable initially | Replaces `user_id` as patient link; backfill; later make non-null and drop `user_id` |
| `created_by_id` FK → `users`, nullable | Cynox `create_uid` (author); `user_id` in this table is currently misused |
| `completed_by_id` FK → `users`, nullable | Cynox `close_user` |
| `enrollment_no` string unique | Human-readable ref (replaces fragile `ANC-<time>` bill ref) |

Keep `lmp`, `gravida`, `parity`, `current_pregnancy`, `alive`, `miscarriage`, `indication`,
`start_date`, `is_active`, `completed_at`, `branch_id`.

Add accessors on the model (no stored EDD column):

- `edd`: `lmp->addDays(280)` (Cynox parity).
- `gestational_age_days/weeks`: `floor($lmp->diffInDays(today())/7)`; display `"N wks"`.
  *Decision:* use standard floor division rather than Cynox's rrule `count()-1` (which can be one
  week high). Document the definition in the UI tooltip.
- `current_pregnancy_label`: `Single | Twins | Triplets | Quadruplets | Other` (mirror Cynox
  choices, stored as `1|2|3|4|>4`).
- `gravida_label` / `parity_label`: map integers to `Primi gravida (G1)` … / `Zero (P0)` …
  (either constants or seeded lookup tables — see open question Q1).

**`antenatal_visits` — new migration/model `AntenatalVisit`:**

`id`, `antenatal_enrollment_id` (cascade), `patient_id`, `branch_id`, `user_id` (author),
`visit_date` (date+time), `visit_no` (auto-increment per enrolment), `weight_kg`,
`systolic`, `diastolic`, `pulse`, `temperature`, `fundal_height_cm`, `fetal_heart_rate`,
`presentation`, `lie`, `engagement`, `complaint` (rich text), `assessment` (rich text), `plan`
(rich text), `follow_up_date`, `status` (`draft|completed`), timestamps, soft deletes.
Relations: `enrollment()`, `patient()`, `author()`, `notes()`, `diagnoses()`, `labRequests()`,
`radiologyRequests()`, `drugRequests()`, `vitals()`.

Fields map to the Cynox 5-step wizard: step 1 → `complaint` (+ template picker), step 4 → `plan`,
steps 2/3/5 → child order rows; the extra maternal/fetal fields are the structured assessment
Cynox never had. All columns nullable so a partial visit can be saved.

**`antenatal_notes` — amend:** add `antenatal_visit_id` (nullable FK), `complaint` and `plan`
columns (rich text, mirroring Cynox `Note`); keep legacy `note` for existing data. Author stays
`user_id` (real auth user here).

**Cross-module nullable links (one new migration):** add `antenatal_enrollment_id` and
`antenatal_visit_id` to `diagnoses`, `lab_requests`, `radiology_requests`, `drug_requests`, and
`antenatal_enrollment_id` to `vital_readings`. This mirrors Cynox's nullable `antenatal` FKs and
enables per-visit tabs, coverage checks and reporting without duplicating order tables.

**Packages/items:** keep current tables. Map Cynox `PackageItem.quantity` → our `limit`
(interpretation: maximum covered uses per service; `null` = unlimited). Every package should
also have a `ServiceItem` + cash-plan `ServiceItemCost` row (aligns with
`docs/plans/hmo-billing-plan.md`, "ensure every catalog model creates a ServiceItem").

### 3.3 View / component plan (Django template → EMR equivalent)

| Cynox template | EMR implementation |
|---|---|
| `index.html`, `enrolments.html` | `resources/views/antenatal/index.blade.php` (extend existing: tabs Active/Completed via `status`, search, package filter) + optional `Livewire\Antenatal\EnrollmentList` for AJAX filtering |
| `new-enrolment.html` | `Livewire\Antenatal\EnrollmentForm` + `resources/views/livewire/antenatal/enrollment-form.blade.php` (modal; patient search, package select, LMP date, obstetric fields) |
| `antenatal-profile.html` | `resources/views/antenatal/show.blade.php` + `Livewire\Antenatal\EnrollmentProfile` (header badges: LMP / EDD / GA / plan status; action menu; tabs: Visits, Diagnoses, Lab, Imaging, Pharmacy, Bills, Notes) |
| `antenatal-notes.html` | `Livewire\Antenatal\VisitList` + `.../visit-list.blade.php` (table, "Record visit" only when active) |
| `antenatal-notes-add.html` | `Livewire\Antenatal\VisitWizard` + `.../visit-wizard.blade.php` — Alpine-driven 5 steps with Livewire validation per step; dynamic repeaters; rich text via existing Trix/Summernote; AJAX selects for ICD-10, LabTest, RadiologyTest, Drug/Generic; fulfilment location selectors. Persist through extracted `ChartingService`. |
| `antenatal-note-details.html` | `Livewire\Antenatal\VisitDetail` — scoped to **this visit** (fix Cynox limitation) |
| `antenatal-enrolment-details.html`, `enrolment-history.html` | `Livewire\Antenatal\EnrollmentDetails` + `EnrollmentHistory` modals |
| `config/packages*.html` | Existing `AntenatalPackageManager` / `AntenatalPackageItemManager` — extend with tariff/ServiceItem sync and use-limit labels |
| `config/locations*.html` | Settings page: map ANC service points to existing `Branch` / `Clinic` / lab-radiology-pharmacy locations; no new location table unless needed |
| `config_home` | Extend `resources/views/settings/antenatal/index.blade.php` with lookups/flags |

Navigation: extend `layouts/partials/sidebar.blade.php` entry with `@if($settings->show_antenatal)`
and keep `@can('read-antenatal')`; add the flag to `SystemSettings` and `BranchSettings`.

### 3.4 Controller / route / permission plan

- `AntenatalEnrollmentController`: implement `create`, `store`, `edit`, `update`, `destroy`,
  `complete` (sets `completed_at`, `is_active=false`, `completed_by_id`) in addition to existing
  `index`/`show`; authorise via Spatie policies in each method.
- New `AntenatalVisitController`: `store`, `show`, `edit`, `update`, `destroy` (the wizard may
  call it via Livewire; keep HTTP endpoints for non-Livewire clients/prints).
- Route groups:

```php
Route::middleware(['auth','ensure-active-branch','license','not-patient',
                   'permission:read-antenatal'])
     ->prefix('app')->as('app.')->group(function () {
         Route::resource('antenatal-enrollments', AntenatalEnrollmentController::class);
         Route::post('antenatal-enrollments/{enrollment}/complete', ...)->name('...complete');
         Route::resource('antenatal-enrollments.visits', AntenatalVisitController::class)
              ->shallow();
     });
```

  Add `create-antenatal`, `update-antenatal`, `delete-antenatal` middleware on mutating routes
  (existing permissions are already seeded).
- Every query scoped through `BranchAware`; every record scoped to the enrolment's `patient_id`
  before update/delete (fix current note-deletion hole).

### 3.5 Billing / coverage integration (the highest-value part of the port)

1. Enrolment charge: replace direct `Billing::create()` with
   `BillingService::createCharge(...)` using the package's `ServiceItem`/tariff for the patient's
   plan; unique `enrollment_no` / generated `bill_ref`; cover/payable split from `ServiceItemCost`.
2. Package items: ensure each maps to a `ServiceItem` so the in-flight plan/coverage machinery
   recognises them; seed tariffs for the default cash plan.
3. Coverage: fix `AntenatalService` (`use App\Models\Drug`, consultation → `Specialty` mapping,
   use `patient_id`), convert it into a service used by `ServiceRequestHandler` at order creation:
   if an active, paid enrolment covers the service and the use limit is not exhausted, charge 0 to
   the patient / mark covered and record usage in a proper ledger row (not inferred from bills).
   Return the exact Cynox-style reasons: `unpaid_package`, `limit_exceeded`.
4. Wizard orders: go through the same `ServiceRequestHandler` used by charting; tag resulting
   rows with `antenatal_enrollment_id` / `antenatal_visit_id`; fulfilment locations mirror Cynox's
   `lab_location_id`, `scan_location_id`, `pharmacy_location_id`.
5. Remove the stale `App\Models\Antenatal` references in `BillingService.php` / `BillingController.php`.

### 3.6 Reports & downstream

- ANC register (patient, enrolment date, LMP, EDD, GA, package, status, payment state) — CSV via
  `ReportController::exportRevenue()` pattern.
- ANC visit/encounter summary per patient and per visit, including investigations and prescription
  lines; Excel via an `app/Exports/AntenatalVisitExport.php`.
- Package utilisation vs limits (replaces Cynox's billing-inferred usage).
- Labour link: when the labour/delivery module is built, add `antenatal_enrollment_id` and `parity`
  columns to its risk-assessment record and auto-fill from the active enrolment (Cynox pattern in
  `labour/forms.py` + `templates/labour/assessments.html`). Out of scope for the first release.

---

## 4. Implementation phases (ordered, each independently reviewable)

### Phase 0 — Coordination & safety (no schema changes)
- Commit or explicitly freeze the in-flight billing/HMO work; record the migration timestamp range
  currently in flight (`2026_11_17_*`, `2026_11_18_*`) so new migrations sort after them.
- Snapshot `database/database.sqlite` (tables are empty, but schema is shared with active work).
- Resolve the two remaining domain questions below (Q1 lookups, Q3 coverage semantics).
- Acceptance: clean baseline; `php artisan migrate --pretend` runs; `php artisan test` baseline recorded.

### Phase 1 — Data foundation & identity repair
- Migration: add `patient_id`, `created_by_id`, `completed_by_id`, `enrollment_no` to
  `antenatal_enrollments`; backfill `patient_id` from `user_id` where a matching `patients.id`
  exists; log mismatches; keep `user_id` temporarily.
- `AntenatalEnrollment`: relations (`patient()`, `creator()`, `completer()`, `visits()`,
  `notes()`), `edd`, `gestationalAge`, label accessors, `complete()` method; `BranchAware`.
- `Patient`: `antenatalEnrollments()` / `activeAntenatalEnrollment()` switch to `patient_id`.
- `AntenatalProfile::enroll()` and `AntenatalService` switch to `patient_id`; unique bill ref.
- Fix `VitalReading::$fillable` (`check_in_id`).
- Feature tests: enrolment creation, EDD/GA maths, branch scoping, backfill verification.
- Acceptance: no new code reads a Patient id from a `user_id` column; existing rows preserved.

### Phase 2 — Clinical visit model & persistence service
- Migrations: `antenatal_visits`, amend `antenatal_notes` (`visit_id`, `complaint`, `plan`),
  nullable antenatal FKs on `diagnoses`, `lab_requests`, `radiology_requests`, `drug_requests`,
  `vital_readings`.
- Models + factories + relations; `AntenatalVisit` status constants; soft deletes.
- Extract `App\Services\ChartingService` from `CheckInController::storeCharting()`; parameterise
  target visit/enrolment; keep old controller behaviour unchanged; cover with a golden-master test.
- Fix `AntenatalService` and add a `CoverageService` interface or extend it for the new call site.
- Acceptance: charting via old path and new ANC path produce equivalent order/billing rows.

### Phase 3 — Views & workflow (UI)
- Full `AntenatalEnrollmentController` CRUD + `complete`; `AntenatalVisitController`; routes and
  policies per §3.4.
- Blade pages: `antenatal/index.blade.php`, `antenatal/show.blade.php` (extend, don't overwrite
  user changes blindly).
- Livewire components: `EnrollmentList`, `EnrollmentForm`, `EnrollmentProfile`, `VisitList`,
  `VisitWizard`, `VisitDetail`, `EnrollmentDetails`, `EnrollmentHistory` + matching views under
  `resources/views/livewire/antenatal/`.
- Feature flags `show_antenatal` in `SystemSettings` / `BranchSettings`; sidebar + settings card.
- Livewire tests: wizard step validation, save, scoped deletions, close/reopen, permission denial.
- Acceptance: a clinician can enrol → open profile → record a 5-step visit → view it → close the
  episode; all data visible in the correct tabs.

### Phase 4 — Billing & coverage wiring (after billing work is stable)
- Package tariff sync (`ServiceItem` + `ServiceItemCost`), use `BillingService::createCharge()` on
  enrolment; remove stale `App\Models\Antenatal` references.
- Hook `AntenatalService::checkCoverage()` into `ServiceRequestHandler` and the wizard; add a real
  usage ledger row per covered service (table `antenatal_package_usages`).
- Tests: unpaid package blocked, covered service free, limit exceeded, limit null = unlimited.
- Acceptance: financial behaviour matches Cynox rules (§1.4 step 2) but through EMR's ledger.

### Phase 5 — Settings, reports, polish
- Package manager: show `limit` semantics, tariff sync status, enable/disable; gravida/parity
  options seeder; service-point mapping UI.
- ANC register CSV + visit summary Excel; print view for a visit.
- Audit trail: model events (spatie activity log if already used; otherwise `created_by/updated_by`).
- Acceptance: reports reconcile with bills/orders; settings changes take effect without code edits.

### Phase 6 — Labour link & future integration
- Add the antenatal link/auto-fill to labour risk assessment when labour management is built
  (currently a placeholder per `docs/plans/insurance-admissions-screens-plan.md:250`).
- Consider online appointment check-in routing to ANC profile (Cynox §1.4 step 1) once clinic
  routes are configured.

---

## 5. Testing strategy

- `tests/Feature/Antenatal/EnrollmentTest.php` — enrol, change package (deactivate old), close,
  branch isolation, permissions, Patient-id identity.
- `tests/Feature/Antenatal/VisitWizardTest.php` — `Livewire::test(VisitWizard::class)`; step
  validation, empty/complete saves, wrong-enrolment IDs rejected.
- `tests/Feature/Antenatal/CoverageTest.php` — package paid/unpaid, item coverage, usage limits,
  billing totals via `BillingService`.
- `tests/Feature/Antenatal/ChartingServiceTest.php` — parity with existing charting output.
- `tests/Unit/AntenatalEnrollmentTest.php` — EDD, GA, labels, `current_pregnancy` choices.
- Run `php artisan test --filter=Antenatal` in CI; assert no regression in billing suite.

## 6. Risks & mitigations

| Risk | Mitigation |
|---|---|
| In-flight billing work changes APIs mid-implementation | Phase 4 gated on stability; integrate via `BillingService`/`ServiceRequestHandler` interfaces only |
| `user_id`-as-patient convention pervasive | Additive `patient_id`, backfill, no new usage; only drop legacy column in a separate later migration |
| Hidden coupling of charting code | Extract `ChartingService` with golden-master tests before reuse |
| Package/tariff semantics (Cynox quantity vs our limit) | Confirm with domain owner (Q3); document in UI |
| Rich text XSS (Cynox renders raw HTML) | Sanitise on save/render (existing rich-text package helpers) |
| Large wizard (903-line Django template) | Build incrementally per step; each step independently saveable as draft |

## 7. Decisions & remaining questions

**Decided:**
- **Release scope:** core workflow first (enrolment + profile + 5-step visit wizard + package
  billing/coverage); settings/reports and labour link deferred to Phases 5–6.
- **Visit architecture:** structured `AntenatalVisit` per encounter, with exam fields and linked
  orders; `AntenatalNote` retained for narrative.
- **Identity repair:** additive `patient_id` in Phase 1 with backfill; `user_id` kept temporarily
  until the billing work is merged.

**Still open (to settle in Phase 0):**
1. **Q1 — Obstetric lookups:** keep `gravida`/`parity` as integers with label constants, or create
   seeded lookup tables with the exact Cynox 12+12 labels? (Recommendation: constants first;
   lookup tables only if labels need admin editing.)
2. **Q3 — Coverage semantics:** should package items remain "N uses" limits (`limit`), or revert to
   Cynox's "quantity of units covered" with tariff-based zero-rating? (Affects Phase 4.)

---

## Appendix A — Field mapping quick reference (Cynox → EMR target)

| Cynox `Enrolment` | EMR now | EMR target |
|---|---|---|
| `patient` | `user_id` (wrong key) | `patient_id` |
| `create_date` / `create_uid` | `created_at` / — | `created_at` / `created_by_id` |
| `indication` | `indication` | unchanged |
| `lmp_date` | `lmp` | unchanged (+ EDD/GA accessors) |
| `edd_date` | — | computed only (do not store) |
| `gravida` / `parity` FK | int `gravida` / `parity` | int + label accessor (or lookup tables) |
| `alive` / `abortions` | `alive` / `miscarriage` | unchanged |
| `current_pregnancy` | `current_pregnancy` | + choices constant |
| `package` | `antenatal_package_id` | unchanged |
| `active` / `close_date` / `close_user` | `is_active` / `completed_at` / — | + `completed_by_id`, `complete()` |
| `Note.complaint` / `Note.plan` | `AntenatalNote.note` | `complaint` / `plan` + `visit_id` |
| `PackageItem.service` / `quantity` | `itemable_*` / `limit` | unchanged + ServiceItem tariff sync |

## Appendix B — Cynox URL/route inventory (for feature parity checking)

Module: `''` home; `enrolments`; `enrolment/new`; `enrolment/<id>/` (profile);
`enrolment/<id>/close`; `enrolment/<id>/details`; `enrolment/<id>/details/update`;
`enrolment/<id>/fragment/notes`; `.../notes/add`; `.../notes/<note_id>/details`;
`enrolment/history/<patient_id>`.
Config: `''`, `locations`, `locations/add`, `locations/<pk>/edit`, `packages`,
`packages/add`, `packages/<pk>/edit`.
