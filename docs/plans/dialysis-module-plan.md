# Dialysis Module — Study & Implementation Plan

Study of the `cynox_health` (Django) dialysis module — from view functions and models through
template/UI and process — and a staged plan to implement the equivalent in this Laravel 12 /
Livewire 3 EMR.

Status: **plan agreed — no application code changed by this study**.

Confirmed decisions (owner, 2026-11-18):
- **Extend `DialysisSession`** as the treatment record; no separate `DialysisTreatment` episode.
- First release = **core workflow + billing**: scheduling, session profile with prescription /
  machine / pre-post / labs / meds / measurements, and per-session charges via `BillingService`.
  Operational tabs (stations, tasks, fluid, consumables, consent) and machine maintenance are
  deferred to Phases 4 and 6.
- **No payment gate** on starting a session (match Cynox); charges are billable but do not block care.

Companion plan: `docs/plans/antenatal-module-plan.md` (same staged approach and guardrails).
Related in-flight work: the billing/HMO overhaul uncommitted in the working tree
(`2026_11_17_*`, `2026_11_18_*` migrations, `BillingService`, `ServiceRequestHandler`, etc.).
New migrations should sort **after** those timestamps and Phase 5 must wait for that work to be
committed or frozen.

---

## 1. How `cynox_health` implements dialysis

### 1.1 Shape of the module and process

```
Feature flag ("dialysis" in enabled_specialty_apps)
   → Django function view (login + doctor/nursing OR-permission)
   → ModelForm(s) / inline formsets
   → model.save() side effects (Bill creation, bill deactivation, Appointment)
   → JSON response / AJAX fragment into modal or lazy tab
```

The workflow is a **treatment request** (`PatientDialysis`) that progresses through states and
accumulates structured records in child tables. It is not a single wide form:

1. Configure a dialysis **service** (price via `ServiceItem` + cash-plan `ServiceItemCost`),
   **rooms/locations**, **machines**, disinfectant/disinfection types.
2. Create a treatment request for a patient: service, location, diabetic flag, nephrologist,
   `schedule` (morning/afternoon/evening/night). On insert, create a `Bill`.
3. Optionally set the room and treatment start/end → creates/updates an `Appointment`
   (`status='active'`).
4. Work through the treatment profile's 13 lazy tabs: consent, prescription info, machine info,
   pre/post treatment info, lab results, medications, measurements, checklist, nursing tasks,
   fluid chart, consumables, plus patient-wide vitals/labs/prescriptions/imaging/bills.
5. Close with an `outcome` (`success`/`negative`): ends related tasks, optionally opens a
   post-treatment machine disinfection form. Cancel instead: cancels tasks and deactivates bills.

Source files:

| Concern | File |
|---|---|
| Models / business rules | `dialysis/models.py` (313 lines) |
| Forms / crispy layouts | `dialysis/forms.py` (474 lines) |
| 35 workflow views | `dialysis/views.py` (559 lines) |
| Module URLs | `dialysis/urls.py` (55 lines) |
| Config views / URLs | `dialysis/config_views.py` (234), `dialysis/config_urls.py` (26) |
| Templates | `templates/dialysis/**` — 45 files, ~5,592 lines |
| Bill FK | `main/models.py:1239` — `Bill.patientdialysis` |
| Appointment FK | `main/models.py:792-793` — `Appointment.patient_dialysis` |
| Task / Fluid / Checklist / Consent FKs | `admissions/models.py:182,295`; `procedures/models.py:116,163` |
| Consumables FK | `consumables/models.py:79` — `PatientConsumable.patient_dialysis` |
| Feature flag / menu | `Enviro/urls.py:213-244`, `Enviro/config_urls.py:101-132`, `main/views.py:371-378` |
| APIs | `main/api.py:1892-2062` (7 Tastypie resources) |

### 1.2 Data model (verbatim choices and fields)

Choices (verbatim):

```python
OUTCOME_STATUS = [('success', 'Successful Treatment'), ('negative', 'Unsuccessful Treatment')]
TREATMENT_ACCESS = [('cvc', 'Central venous catheter'), ('avf', 'Arteriovenous fistula'),
                    ('avg', 'Arteriovenous graft'), ('pdc', 'Peritoneal dialysis catheter')]
PatientDialysis.schedule = [('morning','Morning'), ('afternoon','Afternoon'),
                            ('evening','Evening'), ('night','Night')]
DialysisLabResult.type = [('pre','Pre-Lab Result'), ('post','Post-Lab Result')]
TreatmentInfo.type = [('pre','Pre-Treatment'), ('post','Post-Treatment')]
```

There is **no** dialysis "type", "frequency" or session-number field in Cynox. Do not invent one
from the UI language; `schedule` is the only scheduling concept.

| Model | Fields (abridged to those that carry workflow) |
|---|---|
| `Dialysis` | `name`; generic relation to `ServiceItem`; `default_price` = cash-plan tariff |
| `Machine` | `name` (labelled "Serial No."), `description` |
| `DisinfectantType`, `Disinfectant`, `ResolutionType`, `PostTreatmentMachineDisinfectionType` | `name` (+ `type` on Disinfectant) |
| `PatientDialysis` | `create_date`, `service` FK, `cancelled`, `concluded`, `create_uid`, `patient`, `diabetic` ("Patient is a known Diabetic"), `location`, `nephrologist`, `schedule`, `outcome` |
| `PrescriptionInformation` | `dialyzer_make` (default `Nipro`), `dialyzer_model`, `base_sodium_level` (140), `base_bicarb_level` (35), `bfr` (Blood Flow Rate), `dfr` (Dialysate Flow Rate), `dialysate_bath`, `weight`, `duration`, `primary_access` (TREATMENT_ACCESS), `needle_gauge`, `heparin_bolus`, `heparin_maint`, `heparin_stop_time`, `auto_flow` (default `1.5x`), `uf_profiling`, `sodium_variation_system`, `justification` |
| `MachineInformation` | `machine` FK, `machine_conductivity`, `manual_conductivity`, `machine_temperature`, `alarms_test_passed`, `pressure_holding_test_passed`, `recirculation_performed`, `ph` |
| `TreatmentInfo` | `type` (pre/post), `weight`, `bp`, `pr`, `temp`, `resp`, `complaints`, `access_check_performed`, `patent`, `blood_drawn`, `last_post_weight`, `goal`, `bolus`, `clotting_time`, `actual_ktv` |
| `DialysisLabResult` | `type` (pre/post), `lab` FK → `lab.Parameter`, `value` |
| `DialysisMedication` | `drug` FK → `pharmacy.Generic`, `administered_time`, `dosage` |
| `DialysisMeasurement` | `vital` FK → `main.Vital`, `value`, `comment` |
| `DisinfectionLog` | `machines` M2M, `disinfection_types` M2M, `disinfectant` FK → `consumables.Consumable`, `complete`, `passed`, `done_by`, `reviewed_by`, `comment`, `treatment` FK |
| `MalfunctionReport` | `date`, `machine`, `reported_to`, `problem`, `fixed_by`, `fixed_on`, `resolution` + `MalfunctionResolutionState` children (`type`, `type_state`, `comment`) |

`PatientDialysis` derived behaviour:

- `started`: true if **any** related record exists (consent, checklist, treatment info, fluid
  chart, measurement, consumable, medication, lab result, prescription info).
- `machine`: first `MachineInformation.machine`, else `None`.
- `status` precedence: `Cancelled` > `Concluded` > `Active` (started) > `Pending`.
- `save()` on insert: inject `create_uid` from request-global staff and create a `Bill` for the
  service's `ServiceItem`. On update with `cancelled=True`: deactivate all linked bills.
- Only `PatientDialysis` is registered with `simple_history`; no signals.

### 1.3 Views → business rules (from `views.py`)

| View | Lines | Rules |
|---|---:|---|
| `dialysis_home` | 24-40 | login + doctor/nursing; session `active_module='dialysis'`; builds menu cards |
| `dialysis_new_treatment` | 159-171 | POST reopens patient/service querysets, validates `NewDialysisTreatmentForm`, saves |
| `dialysis_treatments` | 174-194 | filters `active` = not cancelled & not concluded, `concluded`, date range (`start`/`stop`), patient; page size 10 |
| `dialysis_treatment_profile` | 197-200 | renders 13-tab workspace with `OUTCOME_STATUS` |
| `dialysis_instance_close` | 203-216 | sets `concluded=True`, `outcome`, ends `Task`/`TaskData`; swallows exceptions |
| `set_dialysis_room` | 219-236 | creates/updates `Appointment` with room, start, end, `status='active'` |
| `dialysis_instance_cancel` | 239-250 | `cancelled=True`, cancels tasks; `Bill` deactivation happens in `save()`; permission `main.can_cancel` |
| `prescription_info_update` / `treatment_machine_info_update` | 272-301 | upsert first related record of each type |
| `pre_post_treatment_info*` | 304-334 | choose pre/post type, then upsert first `TreatmentInfo` of that type |
| `lab_result_add` / `medications_add` / `measurement_add` | 346-430 | inline formsets; `drug` queryset disabled on GET, reopened on POST; assign `treatment` on save |
| `dialysis_instance_tasks*` | 433-474 | checklist formset + `done` action (`done_by`, `done_on`) |
| `dialysis_instance_nursing_tasks*` | 477-514 | `Task(patient_dialysis, patient)` then `TaskData` rows |
| `fluid_chart_add` | 532-544 | saves `FluidChart` with `patient_dialysis=instance`; tab shows `Sum('volume')` |
| `post_treatment_disinfection` | 547-559 | `DisinfectLogForm(patient_dialysis=instance)` — but form never assigns the FK (bug) |
| Consent views | 253-269 | view/add via `Consent` model + signature-pad canvas; print template broken (missing `setting`) |
| Config views | `config_views.py` | locations, services, machines, disinfectant/disinfection types; AJAX POST → JSON; several unprotected |

Forms of note: `ServiceForm.save()` creates the `ServiceItem` + cash `ServiceItemCost` and shows
`default_price` with a currency mask; `DialysisTreatmentSetRoomForm` restricts locations to
`service_type='dialysis'` in the current branch and validates start/end datetimes;
`NewDialysisTreatmentForm` disables patient/service querysets on GET and reopens them on POST.

### 1.4 Templates → UI map

| Template | Purpose / UI |
|---|---|
| `home1.html` | Module menu cards (treatments, malfunction, disinfection, consumables) |
| `treatments-home.html` | Pending/active + concluded tabs, AJAX `data-remote`, `localStorage.dialysisTreatmentsActiveTab` |
| `treatments.html` | New-request modal + request table; select2 patient/service, daterangepicker, patient filter, pagination, cancel confirm |
| `dialysis-profile.html` | Central workspace: patient header, actions (Consent, Prescription, Machine, Pre/Post, Room, Conclude with outcome, Cancel), 13 lazy tabs; `localStorage.dialysisPatientTabActive` |
| `dialysis-set-room.html`, `prescription-info.html`, `machine-info.html` | Crispy modal forms, AJAX POST |
| `treatment-info.html` | Pre/post chooser step then compact form; boolean "Yes/No" formatting |
| `lab-results.html`, `medications.html`, `measurements--vitals.html` | `$.formset` dynamic rows, select2 for lab parameter / generic drug / vital, separate pre/post tables |
| `task-list.html`, `tasks.html` | Checklist with action checkbox + SweetAlert; nursing task sheet with process/stop |
| `fluid-chart.html` | Fluid entries table with cumulative total + add modal |
| `consumables.html` | Consumables list, new-request link with `?patient_id&dialysis_id` |
| `consent.html`, `print-consent.html` | SignaturePad canvas, witness relationship, print view |
| `disinfection-logs*.html`, `malfunction-reports*.html` | Tabs + DataTables + inline formsets for machine maintenance |
| `config/*.html` | DataTables CRUD cards: locations, services, machines, disinfectant types, disinfection types |

Assets/conventions: crispy bootstrap4, `CustomField`/`CustomCheckBox`, selectpicker + select2 AJAX,
flatpickr/daterangepicker, `$.formset`, `AIM.submit`, SweetAlert2, toastr, lazy `data-remote` tabs
with `localStorage`, JSON `{status,message,errors}` responses.

### 1.5 Cross-module integration

- **Billing:** `Bill.patientdialysis` FK; one bill per treatment on creation; billing reports filter
  by `patientdialysis__location_id`. Cancellation deactivates bills. No dialysis-specific queue —
  queue rows come from consumables/billing splits, so do not invent one.
- **Appointments:** `Appointment.patient_dialysis` FK; room scheduling creates/updates an
  appointment with `status='active'`; rooms are branch-scoped `Location(service_type='dialysis')`.
- **Consumables:** `PatientConsumable.patient_dialysis` FK; the consumables tab passes
  `dialysis_id` into the consumable request form; stock decrement/billing happens there when
  status becomes `packaged`.
- **Tasks / fluid / checklist / consent:** nullable `patient_dialysis` FKs on
  `admissions.Task`, `admissions.FluidChart`, `procedures.CheckList`, `procedures.Consent`.
  Closing/cancelling ends/cancels tasks.
- **Package enrolment:** package items of type `Dialysis` create requests via `bulk_create` with
  first location and `schedule='morning'` — which bypasses `save()` (no bill, no creator, no audit).
- **Patient profile:** no dialysis tab; access is through the specialty menu and treatment profile.
- **Feature flag:** both main and config URL sets are mounted only when `dialysis` is in
  `enabled_specialty_apps`; sidebar/app-tile gated by flag + doctor/nursing permissions.

### 1.6 Do **not** copy these Cynox defects

- Unprotected treatment/config views (most detail POSTs have no decorator).
- Silent `except Exception: pass` in close/cancel; GET checklist action returns
  `status:success, message:"Invalid Access"`.
- No-op deletion in malfunction-report edit; `print-consent` uses `setting` never passed by the view.
- `DisinfectLogForm` never assigns `treatment` → post-treatment logs lose their session link.
- `ServiceForm.save()` uses `super().clean()` instead of `cleaned_data` and returns `None`.
- Queryset disabled on GET and only reopened in one POST view (patient/service/drug selects).
- `bulk_create` package enrolment bypassing billing/audit; `globals.user.staff` injection.
- `default_price` only catches `DoesNotExist` (can fail with no plan or duplicate tariffs).
- Dead/copied templates: all procedure/anaesthesia/categories HTML under `templates/dialysis/`,
  bleach-disinfection logs (links to procedure routes), commented disinfectant CRUD, broken
  `DisinfectantResource` edit link.

---

## 2. Current state of our EMR

### 2.1 What already exists

| Layer | Files | State |
|---|---|---|
| Models | `Dialysis`, `DialysisSession`, `DialysisNote` | Catalog + scheduling + free-text notes only |
| Migrations | `2026_02_22_133925_create_dialyses_table.php` (orphan), `2026_03_19_000000/000001/140543/200012/200016`, service-item enum migrations | `dialysis`, `dialysis_sessions`, `dialysis_notes` exist |
| Controller | `DialysisSessionController` | Only `show()`; loads relations + wallet/outstanding; no auth, no billing |
| Livewire | `DialysisSessions` (list/schedule/status), `Dialysis/Notes`, `Settings/DialysisManager` | Basic CRUD/list; no clinical data |
| Views | `dialysis/index.blade.php`, `dialysis/show.blade.php`, `livewire/dialysis-sessions.blade.php`, `livewire/dialysis/notes.blade.php`, settings pages | One profile page with Notes/Overview/Vitals/Allergies/Labs tabs |
| Routes | `app.dialysis.index` (closure), `app.dialysis.show`, `app.settings.dialysis` | No store/update/delete routes; no permission middleware |
| Billing plumbing | `ServiceRequestHandler` maps `dialysis` → `Dialysis`; `ServiceItemBackfillSeeder` includes it; `PlanServiceController` tariff UI supports it | Present but **never called** by dialysis |
| Permissions | `create/read/update/delete-dialysis` seeded | Only `read-dialysis` in sidebar, no route checks |
| Feature flag | none | `clinic_type = dialysis_center` exists, but no `show_dialysis` boolean |
| Tests | none | Zero dialysis tests |

Current schema:

```
dialysis(id, name, price decimal(10,2), description, timestamps)
dialysis_sessions(id, patient_id→patients, dialysis_id→dialysis, user_id→users nullable,
                  scheduled_at, started_at, ended_at,
                  status enum(scheduled,in_progress,completed,cancelled), notes,
                  amount_billed decimal(10,2) nullable, branch_id NOT NULL, timestamps)
dialysis_notes(id, dialysis_session_id, user_id, note, timestamps)
```

### 2.2 Gaps versus Cynox

No treatment registration/enrollment, room/machine assignment, recurring `schedule` slot,
structured pre/post assessment, prescription/machine info, lab results, medications, measurements,
checklist/nursing tasks/fluid chart, consumables link, consent, malfunction/disinfection logs,
per-session billing rows, reports/exports, patient-profile integration, feature flag,
server-side authorisation or tests. The profile's Vitals/Allergies/Labs tabs are patient-wide, not
session-scoped.

### 2.3 Structural risks

1. **Unsafe delete:** `DialysisManager::delete()` hard-deletes a service type; FK
   `cascadeOnDelete` silently deletes every session and note for that type.
2. **Unvalidated status transitions:** `updateStatus($id, $newStatus)` accepts any string →
   DB enum errors; no state machine (e.g. cancelled → in_progress allowed).
3. **No authorisation:** list mutations and settings CRUD are open to any authenticated user;
   permissions `create/update/delete-dialysis` are seeded but unused.
4. **Billing bypass:** `amount_billed` is copied from `$dialysis->price` at scheduling; no
   `Billing` row, no tariff/co-pay, no `bill_ref`; cancellation does not void a bill.
5. **Null author:** `dialysis/show.blade.php:197` calls `$dialysisSession->user->FullName()` while
   `user_id` is nullable (`nullOnDelete`).
6. **Duplicate narrative:** `dialysis_sessions.notes` and `dialysis_notes` both hold free text.
7. **Orphan table:** `2026_02_22_133925_create_dialyses_table.php` creates `dialyses`, unused.
8. **Naming/layout:** `App\Livewire\DialysisSessions` sits outside `App\Livewire\Dialysis`; no
   `SoftDeletes` on any dialysis model (contrary to an earlier note in the antenatal plan —
   corrected there); no indexes on status/scheduled_at; patient filter missing from `$queryString`.
9. **In-flight work:** `DialysisSessionController.php` is modified (outstanding balance switched to
   `->unsettled()`); billing/HMO files are heavily modified/untracked. Do not overwrite.

### 2.4 Patterns to reuse

- `App\Traits\BranchAware` + `BranchScope` for every new dialysis model.
- `AdmissionController.php:60-94` — `DB::transaction()` + `lockForUpdate()` conflict handling and
  idempotent `bill_ref`; `BillingService::createCharge(...)` as the single charge entry point.
- `CheckInController::storeCharting()` — vitals/diagnosis/order persistence via
  `ServiceRequestHandler`; `checkins/complaint.blade.php` for rich text + dynamic repeaters;
  `App\Livewire\LabRequestForm.php` for `rows[]` + `addRow/removeRow` validation in Livewire.
- `DentalController` / `OphthalmologyController` — full CRUD, validation, branch/user stamping.
- `SystemSettings` / `BranchSettings` / `BranchSettingsService::$overridable` + settings migration
  for `show_dialysis`; `@if($settings->show_*) @can('read-*')` sidebar pattern.
- `layouts/partials/global-modal.blade.php` + app.js modal handling for AJAX fragments.
- `ReportController::exportRevenue()` (CSV) and `app/Exports/ServiceItemCostExport.php` (Excel).

---

## 3. Target design in our EMR

### 3.1 Guiding principles

1. **Extend `DialysisSession`, don't fork it.** It already is the treatment/encounter record. Add
   missing columns and child tables; keep `Dialysis` as the catalog service.
2. **One record per fact.** Replace Cynox's "first related row wins" and free-text duplication with
   explicit one-to-one/one-to-many child models and unique constraints where appropriate.
3. **Explicit state machine** with constants, validated transitions, and side effects in one
   transactional service (`DialysisSessionService`), not in model `save()` or scattered views.
4. **One billing path** through `BillingService::createCharge()` using the existing dialysis
   `ServiceItem` tariff; cancellation voids/deactivates the linked bill.
5. **Authorize every route and component**; use Spatie permissions and policies.
6. **Adapt the UI to Livewire**: tabs remain, but become Livewire components/modal fragments
   rather than `data-remote` partials; no `localStorage` hacks unless needed.

### 3.2 Data model proposal

**Extend `dialysis_sessions`** (additive migration):

| Add | Purpose (Cynox origin) |
|---|---|
| `session_no` string unique | Human-readable request number (new; Cynox has none) |
| `schedule` enum(`morning`,`afternoon`,`evening`,`night`) | Cynox `PatientDialysis.schedule` |
| `station_id` nullable FK → `dialysis_stations` | Room/chair (Cynox `location` + Appointment resource) |
| `scheduled_start`, `scheduled_end` datetimes nullable | Cynox Appointment start/end |
| `machine_id` nullable FK → `dialysis_machines` | Current machine (Cynox `machine` property) |
| `diabetic` boolean default false, `nephrologist_id` nullable | Cynox fields |
| `concluded_at`, `concluded_by_id`, `cancelled_at`, `cancelled_by_id` | Cynox `concluded`/`cancelled`/close audit |
| `outcome` enum(`success`,`negative`) nullable | Cynox `OUTCOME_STATUS` |
| `bill_ref` string nullable unique | Link to billing ledger |
| `presenting_complaint`, `treatment_plan` rich text (or keep `notes` legacy) | Replace duplicated free text |

Status constants and mapping: `SCHEDULED` (Cynox Pending) → `IN_PROGRESS` (Active/started) →
`COMPLETED` (Concluded); from scheduled/in_progress → `CANCELLED`. No transitions out of
completed/cancelled. Completion requires `outcome`. `started` can be derived from
`started_at` (set on first transition) instead of Cynox's nine-table existence checks.

**New child tables (first release = Phase 2–3):**

| Table / model | Columns (adapted from Cynox) |
|---|---|
| `dialysis_prescriptions` / `DialysisPrescription` | `session_id` (unique), `dialyzer_make` (default Nipro), `dialyzer_model`, `base_sodium_level` (140), `base_bicarb_level` (35), `bfr`, `dfr`, `dialysate_bath`, `weight`, `duration`, `primary_access` (cvc/avf/avg/pdc), `needle_gauge`, `heparin_bolus`, `heparin_maint`, `heparin_stop_time`, `auto_flow` (1.5x), `uf_profiling`, `sodium_variation_system`, `justification` |
| `dialysis_machine_infos` / `DialysisMachineInfo` | `session_id`, `machine_id`, `machine_conductivity`, `manual_conductivity`, `machine_temperature`, `ph`, `alarms_test_passed`, `pressure_holding_test_passed`, `recirculation_performed` |
| `dialysis_treatment_infos` / `DialysisTreatmentInfo` | `session_id`, `type` (`pre`/`post`) — **unique together**, `weight`, `systolic`, `diastolic`, `pulse`, `temperature`, `respiration` (decimals instead of Cynox strings), `complaints`, `access_check_performed`, `patent`, `blood_drawn`, `last_post_weight`, `goal`, `bolus`, `clotting_time`, `actual_ktv` |
| `dialysis_lab_results` / `DialysisLabResult` | `session_id`, `type` (pre/post), `lab_test_id` (EMR `LabTest` stands in for `lab.Parameter`), `value`, `user_id` |
| `dialysis_medications` / `DialysisMedication` | `session_id`, `drug_id` or `generic_id`, `administered_at`, `dosage`, `user_id` |
| `dialysis_measurements` / `DialysisMeasurement` | `session_id`, `vital_reference_id`, `value`, `comment`, `user_id` |

**Operational tables (Phase 4):**

`dialysis_stations` (branch, name, code, capacity, active); `dialysis_machines` (branch, serial
no, description, status); `dialysis_checklist_items` (session, text, done, done_by, done_at);
`dialysis_tasks` (session, due_at, description, status, processed_by/at); `dialysis_fluid_entries`
(session, route, volume, administered_at, user_id); `dialysis_consumable_uses` (session,
consumable_request_id nullable, item, quantity, status); `dialysis_consents` (session, statement,
witness name/relationship, signature paths, signed_at).

**Machine maintenance tables (Phase 6):**

`dialysis_malfunction_reports` + `dialysis_malfunction_resolutions`;
`dialysis_disinfection_logs` (session nullable, machines M2M pivot, disinfection types M2M pivot,
disinfectant/consumable FK, complete, passed, done_by, reviewed_by, comment) — always set
`session_id` when created from a treatment (fixes Cynox's lost FK).

**Linkage:** add nullable `dialysis_session_id` to `billings`, `consumable_requests` and
`appointments` (if appointments are used), mirroring Cynox's nullable FKs. All new models use
`BranchAware`; child writes are scoped by the parent session's id and branch.

### 3.3 View / component map (Cynox template → EMR implementation)

| Cynox template | EMR implementation |
|---|---|
| `treatments-home.html`, `treatments.html` | Extend `resources/views/dialysis/index.blade.php` + `Livewire\Dialysis\SessionList` (tabs Scheduled/In progress/Completed/Cancelled, patient + date filters, schedule form, table, actions) |
| `dialysis-profile.html` | Extend `resources/views/dialysis/show.blade.php` + `Livewire\Dialysis\SessionProfile` (header badges, action menu, tabs: Overview, Prescription, Machine, Pre/Post, Labs, Medications, Measurements, Checklist, Tasks, Fluid, Consumables, Bills, Consent) |
| `dialysis-set-room.html` | `Livewire\Dialysis\RoomSchedule` modal (station, scheduled start/end, conflict check) |
| `prescription-info.html`, `machine-info.html` | `Livewire\Dialysis\PrescriptionForm`, `MachineInfoForm` modals |
| `treatment-info.html` | `Livewire\Dialysis\TreatmentInfo` — pre/post chooser + form step |
| `lab-results.html`, `medications.html`, `measurements--vitals.html` | `Livewire\Dialysis\LabResults`, `Medications`, `Measurements` with `rows[]` repeaters + validation |
| `task-list.html`, `tasks.html` | `Livewire\Dialysis\Checklist`, `NursingTasks` |
| `fluid-chart.html`, `consumables.html` | `Livewire\Dialysis\FluidChart`, `Consumables` |
| `consent.html`, `print-consent.html` | `Livewire\Dialysis\Consent` (signature pad) + print Blade with hospital settings passed explicitly |
| `disinfection-logs*.html`, `malfunction-reports*.html` | `Livewire\Dialysis\DisinfectionLogs`, `MalfunctionReports` (Phase 6) |
| `config/*.html` | Extend `Settings\DialysisManager` with stations/machines/types sub-managers under `resources/views/settings/dialysis/` |

Views live in `resources/views/livewire/dialysis/` (existing `notes.blade.php` stays; new ones
follow `kebab-case` naming).

### 3.4 Routes / permissions / feature flag

- Replace the index closure with a `DialysisSessionController` (`index`, `store`, `show`, `update`,
  `destroy`, `complete`, `cancel`, `scheduleRoom`) and add child endpoints for the tab forms.
- Route group: `auth`, `ensure-active-branch`, `license`, `not-patient`, plus
  `permission:read-dialysis`; mutating routes additionally require
  `create-dialysis`/`update-dialysis`/`delete-dialysis`. Config pages require `read-settings`.
- Add a `DialysisSessionPolicy` for view/update/complete/cancel and child-record access; scope
  every lookup by `branch_id` and session id.
- Add `show_dialysis` to `SystemSettings`, `BranchSettings` (casts/fillable),
  `BranchSettingsService::$overridable`, a `SettingsMigration` default, and the settings UI;
  wrap the sidebar item in `@if($settings->show_dialysis) @can('read-dialysis')`.
- Move `App\Livewire\DialysisSessions` into `App\Livewire\Dialysis\SessionList` (keep a temporary
  class alias if existing links must survive).

### 3.5 Billing & integration

1. On session creation (inside `DB::transaction`): generate unique `session_no`/`bill_ref`,
   create the session, then `BillingService::createCharge($dialysis->serviceItem, 'dialysis',
   $billRef, $patient, 1, ['branch_id' => ...])`; remove reliance on `amount_billed` as the
   source of truth (keep it as a display snapshot or drop in a later migration).
2. Completion: require outcome; end related tasks; no new charge.
3. Cancellation: void/deactivate the linked bill via the billing service and cancel tasks;
   never silently swallow exceptions.
4. No payment gate before `in_progress` (confirmed): sessions may start regardless of bill status;
   payment is handled through the normal billing/cashier flow.
5. Lab/medication/measurement rows are session-scoped; per-service investigations/prescriptions
   that need charging go through `ServiceRequestHandler` with category `laboratory`/`radiology`/
   `pharmacy`, tagged with `dialysis_session_id`.
6. Consumables: link by `dialysis_session_id`; existing stock decrement/billing stays in the
   consumables module — do not duplicate it here.

### 3.6 Reports

- Dialysis register: patient, session no, date, schedule, station, machine, status, outcome,
  bill status — CSV via `ReportController::exportRevenue()` pattern.
- Session summary/print: pre/post vitals, prescription, machine checks, labs, meds, fluid balance
  — Excel via `app/Exports/DialysisSessionExport.php`, plus a printable Blade view.
- Utilisation: sessions per station/machine, hours and outcome distribution.

---

## 4. Implementation phases

### Phase 0 — Coordination & safety (no schema changes)
- Confirm the in-flight billing/HMO work is committed or frozen; snapshot `database/database.sqlite`;
  use migration timestamps after `2026_11_18_*`.
- Settle Q4 (Appointments) before Phase 4 and Q5 (legacy table) before Phase 6; preserve the
  currently modified `DialysisSessionController` (`->unsettled()`) when editing.
- Acceptance: clean baseline; `php artisan migrate --pretend` and `php artisan test` pass.

### Phase 1 — Foundation & safety fixes
- Additive migration extending `dialysis_sessions` (§3.2); status constants/state machine;
  `DialysisSessionService` with `schedule`, `start`, `complete(outcome)`, `cancel`, `setRoom`.
- Fix `DialysisSessions`: validate status/notes, authorise actions, conflict-check station/time,
  `$queryString` patient filter + `updatingPatientId()`, branch scoping.
- Fix `DialysisManager::delete()` (block when sessions exist or soft-delete the catalog type);
  guard `user->FullName()` null; consolidate `notes` into `DialysisNote` (backfill).
- Add routes/controller methods, policy, permissions, `show_dialysis` flag + settings UI + sidebar.
- Acceptance: no unsafe delete, no unvalidated transition, all dialysis routes authorised; old
  sessions still visible.

### Phase 2 — Clinical data models
- Migrations + models for prescription, machine info, treatment info (unique `session_id,type`),
  lab results, medications, measurements; relations on `DialysisSession`; `BranchAware` where
  applicable; factories.
- Reusable `rows[]` Livewire form base (mirroring `LabRequestForm`) with per-row validation.
- Acceptance: a complete pre/post dataset can be saved and reloaded via models; no "first row wins".

### Phase 3 — Profile UI & workflow
- `SessionList` + `SessionProfile` and the six clinical tab components; room schedule modal;
  consent placeholder tab; extend `show.blade.php`.
- Livewire tests per component (validation, scoped updates, permission checks).
- Acceptance: create → set room → fill prescription/machine/pre-post/labs/meds/measurements →
  complete with outcome; all visible in the correct tabs.

### Phase 4 — Operational workflow
- Stations/machines CRUD + conflict detection; checklist, nursing tasks, fluid chart,
  consumables linkage, consent + print view.
- Close/cancel side effects on tasks and bills consolidated in `DialysisSessionService`.
- Acceptance: close/cancel updates tasks and bill state atomically; consumables link back to session.

### Phase 5 — Billing integration (after billing work is stable)
- `BillingService::createCharge()` on creation, tariff/co-pay via existing `dialysis` ServiceItem,
  void on cancellation, `bill_ref` on session and bill; no payment gate.
- Tests: tariff applied, single charge per session, cancellation voids, no double billing on edit.
- Acceptance: dialysis revenue appears in existing billing/revenue reports.

### Phase 6 — Settings, maintenance, reports & polish
- Machine maintenance: malfunction reports + resolution lines, disinfection logs with session
  linkage; settings managers for stations/machines/types/registration fee; remove orphan
  `dialyses` table via explicit migration.
- Register/CSV + session summary/Excel exports; print view; dashboard utilisation.
- Acceptance: reports reconcile with sessions and bills; no dead config pages.

Testing is embedded in each phase; see §5.

---

## 5. Testing strategy

- `tests/Feature/Dialysis/SessionWorkflowTest.php` — schedule, start, complete (outcome required),
  cancel, invalid transitions rejected, branch isolation, permissions.
- `tests/Feature/Dialysis/ClinicalDataTest.php` — pre/post uniqueness, lab/med/measurement rows,
  cross-session IDs rejected.
- `tests/Feature/Dialysis/BillingTest.php` — charge via `BillingService`, tariff/co-pay, bill ref,
  cancellation void, idempotency.
- `tests/Feature/Dialysis/OperationsTest.php` — station conflict, task end/cancel, fluid totals,
  consumable linkage, consent print.
- `tests/Feature/Dialysis/Livewire/DialysisSessionsTest.php` — `Livewire::test(...)` validation,
  filters, authorisation (this would be the repo's first Livewire test; Livewire 3 installed).
- `tests/Unit/DialysisSessionTest.php` — status constants/badges/accessors, schedule labels.
- Run `php artisan test --filter=Dialysis`; assert no regression in billing tests.

## 6. Risks & mitigations

| Risk | Mitigation |
|---|---|
| Billing APIs change mid-implementation | Phase 5 gated on stability; use `BillingService`/`ServiceRequestHandler` only |
| Extending `dialysis_sessions` conflicts with in-flight work | Additive columns only; preserve the `unsettled()` change; new migrations sort later |
| Many new tables = large surface | First release limited to Phases 1–3 + billing; ops/maintenance deferred |
| Cynox "first row wins" ambiguity | Unique constraints and explicit models; no `.first()` semantics |
| Station double-booking | `lockForUpdate()` on conflict check (Admission pattern) |
| Signature/image storage for consent | Store uploads on disk with validation; never raw base64 in DB |
| Feature-flag/license interaction | Follow SettingsController's `LicenseService` guard for toggles |
| Existing sessions have `notes` only | Backfill into `DialysisNote`; keep legacy column read-only |

## 7. Decisions & open questions

**Decided:**
- `DialysisSession` is extended as the single treatment record; child tables hold clinical data.
- First release = core session workflow + per-session billing (Phases 1–3 and 5); operational tabs
  and machine maintenance come later (Phases 4 and 6).
- No payment gate — care is never blocked by an unsettled bill.

**Still open (to settle before the relevant phase):**
1. **Q4 — Appointments:** store room/start/end only on the session (recommended), or also create
   `Appointment` rows so sessions appear in the calendar as Cynox does? (Needed before Phase 4.)
2. **Q5 — Legacy `dialyses` table:** drop it in Phase 6, or leave it untouched?

---

## Appendix A — Field mapping quick reference (Cynox → EMR target)

| Cynox | EMR now | EMR target |
|---|---|---|
| `Dialysis` / `default_price` | `Dialysis` + ServiceItem auto-create | unchanged; tariff via `ServiceItemCost` |
| `PatientDialysis` | `DialysisSession` | extend (schedule, station, machine, outcome, audit, bill_ref) |
| `status` property (cancelled>concluded>active>pending) | string enum | constants + state machine |
| `PrescriptionInformation` | — | `DialysisPrescription` |
| `MachineInformation` | — | `DialysisMachineInfo` |
| `TreatmentInfo` (pre/post) | — | `DialysisTreatmentInfo` (unique session+type) |
| `DialysisLabResult` / `Medication` / `Measurement` | — | same names, session-scoped |
| `Location(service_type='dialysis')` + Appointment | — | `DialysisStation` + schedule columns (optional Appointment link) |
| `Bill.patientdialysis` | — | nullable `dialysis_session_id` on `billings` |
| `PatientConsumable.patient_dialysis` | — | nullable `dialysis_session_id` on `consumable_requests` |
| `Task`, `FluidChart`, `CheckList`, `Consent` | — | dedicated `Dialysis*` tables |
| `Machine`, `MalfunctionReport`, `DisinfectionLog` | — | Phase 6 models |

## Appendix B — Cynox route groups (parity checklist)

Main (`/dialysis/`): home; treatments home/new/requests/profile; consent view/add/print;
prescription-info; machine-info; treatment-info view/type/edit; fragments for labs (+add),
medications (+add), measurements (+add), checklist (+add/action), nursing tasks (+add), fluid
chart (+add), consumables; close, cancel, set/room, post-treatment-disinfection; disinfection
logs home/list/add/edit/bleach; malfunction reports list/new/edit.

Config (`/configurations/dialysis/`): locations, services, machines, disinfectant-type,
disinfection-type — each with add/edit; config home.
