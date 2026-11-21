# Reports Page & Reporting Module — Study & Implementation Plan

Study of the `cynox_health` (Django) reports pages and medical-report workflow — views, model
relations, and every UI component — and a staged plan to implement the equivalent in this Laravel
12 / Livewire 3 EMR, focused on the **reports page**.

Status: **plan agreed — no application code changed by this study**.

Confirmed decisions (owner, 2026-11-18):
- **Livewire + Larapex Charts**: migrate filter/table pages to Livewire components, use the
  already-installed `arielmejiadev/larapex-charts` and shared Blade components; remove the
  per-view CDN Chart.js scripts.
- First release = **Phases 1–4**: upgraded dashboard, all departmental detail reports, Excel
  exports, **and** the medical-report request/approval workflow. Phase 5 (extra specialty
  registers, polish) follows later.
- **Medical reports auto-charge** via `BillingService::createCharge()` on request creation and
  void the bill on cancellation; cashier can still record payments normally.
- **Saved/scheduled reports and a custom report builder are deferred** — not in the first release.

Companion plans (same staged approach and guardrails):
- `docs/plans/antenatal-module-plan.md`
- `docs/plans/dialysis-module-plan.md`

Related in-flight work: the billing/HMO overhaul uncommitted in the working tree
(`2026_11_17_*`, `2026_11_18_*` migrations, `BillingService`, `ServiceRequestHandler`,
`Billing::query()->unsettled()`, `Billing::STATUS_PAID`, etc.). Report queries must be written
against the **new** billing API and Phase 4 must wait for that work to be committed or frozen.

---

## 1. How `cynox_health` implements its reports pages

### 1.1 Architecture

```
/reports/  (always mounted)
  └─ reports_home  → dashboard: metric cards + amCharts4 charts + category cards
  └─ /<category>/  → category index: Bootstrap tabs, lazy-loaded via data-remote
        └─ /<detail> → filter form (POST) → paginated table fragment → xlsx export

/medical-reports/  (mounted only when "medical-reports" in special_apps)
  └─ request workflow: new request → findings (Quill) → approve → print / cancel
  └─ /configurations/ → service catalog CRUD with price
```

Two distinct subsystems:

| Subsystem | Purpose | Has models? |
|---|---|---|
| `report/` | Aggregation/routing/dashboard. Reads from every other app. | **No** — `report/models.py` is 3 empty lines |
| `medicalreport/` | Actual clinical report requests with approval workflow. | **Yes** — `Report`, `PatientReport` |

Source files:

| Concern | File |
|---|---|
| Report dashboard + general reports | `report/views.py` (286 lines) |
| Report routes | `report/urls.py` (53 lines) |
| Dashboard/detail templates | `templates/report/**` — 31 templates, ~5,100 lines |
| Medical report models | `medicalreport/models.py` (55 lines) |
| Medical report views/forms/routes | `medicalreport/views.py` (171), `forms.py` (78), `urls.py` (16), `config_urls.py` (12) |
| Medical report templates | `templates/medicalreport/**` — 11 templates |
| Bill FK to medical report | `main/models.py:1236` — `Bill.patientmedicalreport` |
| Generic service/pricing | `main/models.py:684-764` — `ServiceItem`, `ServiceItemCost` |
| Feature flag / menu | `Enviro/urls.py:189, 213-214, 237-238`; `templates/includes/sidebar.html:136-143, 176-182` |
| Date helpers | `main/views.py:61-101` — `get_datetime_range()`, `get_date_range()` |
| Generic xlsx export | `main/views.py:3264-3387`; JS helper `templates/base.html:224-253` |
| API | `main/api.py:1829-1852` — `MedicalReportResource` (GET-only) |

### 1.2 Data model & relations (verbatim)

`report/` has **no models**. Every dashboard number is computed in `report/views.py:17-127`.
All clinical/financial facts come from other apps.

**`medicalreport.Report`** (service catalog item) — `medicalreport/models.py:12-24`:

```python
name = models.CharField(max_length=80)
foos = GenericRelation(ServiceItem, related_query_name='medicalreport_object')

@property
def default_price(self):
    # first non-insurance Plan → ServiceItemCost price; 0 on DoesNotExist
```

**`medicalreport.PatientReport`** (the request) — `medicalreport/models.py:27-55`:

```python
REQUEST_STATUS = [
    ('pending', 'Pending'),
    ('approved', 'Approved'),
    ('unapproved', 'Awaiting Approval'),
    ('cancelled', 'Cancelled'),
]

patient         = FK('main.Patient', CASCADE)
exam            = FK(Report, CASCADE)
note            = TextField(null=True, blank=True)
status          = CharField(max_length=20, choices=REQUEST_STATUS, default='pending')
create_date     = DateTimeField(auto_now_add=True)
create_user     = FK('main.Staff', CASCADE, related_name='reports_created_by_user')
approve_date    = DateTimeField(null=True)
approve_user    = FK('main.Staff', CASCADE, related_name='reports_approved_by_user', null=True)
add_note_date   = DateTimeField(null=True)
add_note_user   = FK('main.Staff', CASCADE, related_name='reports_entered_by_user', null=True)
cancel_date     = DateTimeField(null=True)
cancel_user     = FK('main.Staff', CASCADE, related_name='reports_cancelled_by_user', null=True)

class Meta: ordering = ['create_date']
```

Four distinct staff roles are preserved: **creator → note-enterer → approver → canceller**.

`PatientReport.save()` side effects (`medicalreport/models.py:44-55`):
- On insert: overwrites `create_user` from request-global `globals.user.staff`, creates a
  `Bill(service=ServiceItem.objects.filter(medicalreport_object=self.exam).last(), quantity=1,
  patientmedicalreport=self)` and a `Queue(patient=..., group='medicalreport', record_id=self.pk)`.
- On `status='cancelled'`: deactivates all linked bills, then saves.

**`Bill` service FKs** (`main/models.py:1222-1242`) — the central billing fact has one nullable FK
per service type: `patientprocedure`, `patientscan`, `patientlab`, `patientprescription`,
`patientvisit`, `patientantenatal`, `patientconsumable`, **`patientmedicalreport`**, `patientbedcharge`,
`patientvaccine`, `patientdialysis`, `patientpackagesubscription`, `patientwellness`. Plus `service`,
`location`, `generator`, `payer`, `payment_method`, `branch`, `date_last_modified`,
`user_last_modified`.

**Generic pricing chain:** `Report` —GenericRelation→ `ServiceItem` (content_type/object_id,
`category='medicalreport'`) → `ServiceItemCost` (`unique(plan, item)`) → `Plan`. `default_price`
resolves the first non-insurance plan.

**Text relationship diagram:**

```text
main.Patient ─1:N─> medicalreport.PatientReport.patient              [CASCADE]
medicalreport.Report ─1:N─> PatientReport.exam                       [CASCADE]
  Report ─GenericRelation(foos, related_query_name='medicalreport_object')─> ServiceItem
      ServiceItem ─1:N─> ServiceItemCost ─N:1─> Plan  (unique plan,item)
main.Staff ─1:N─> PatientReport.{create,approve,add_note,cancel}_user
PatientReport ─1:N─> main.Bill.patientmedicalreport                  [CASCADE]
PatientReport.save() also creates Queue(group='medicalreport', record_id=pk)  [no FK]
Package enrolment: bulk_create(PatientReport)  → BYPASSES Bill + Queue side effects
```

**Report data sources (what the reports page reads):**

| Report | Source model | Key columns / relations |
|---|---|---|
| Dashboard visits | `Appointment` | `create_time`, `start`, `end`, `status` (active/done), `clinic` |
| Dashboard registrations | `Patient` | `date_registered` |
| Dashboard waiters | `Queue` | `create_time`, `status` (active/blocked), distinct `patient` |
| Dashboard expired/low-stock | `BatchLine`, `Drug` | `expiration`, `quantity`, `low_stock_threshold`, `active` |
| Dashboard cash points | `Location(service_type='billing')` → `Bill` | `active=True`, `bill_type='debit'`, `amount` |
| Dashboard revenue by category | `ServiceItem` | `category`, annotate `Sum(bill__amount)` for credit bills |
| Visits | `Appointment` | date, clinic, status |
| Registrations | `Insurance` | `active`, `plan`, `patient__date_registered`, `primary`, `dependent` |
| Diagnoses | `PatientDiagnosis` | `create_date`, `diagnosis`, `patient__gender` |
| Vitals | `PatientVital` | `create_date`, `type`, `abnormal`, `patient__gender` |
| Admissions | `Admission` | `create_date`, `ward`, `status`, `outcome` |
| Consultations | `PatientVisit` | `create_time`, clinic/specialty, status, `consultationnote__create_uid` |
| Pharmacy | `BatchLine`, `Drug`, `PrescriptionLine` | `expiration`, location, status (done/pending/packaged) |
| Lab / Radiology / Procedures | `PatientLab`, `Scan`, `PatientProcedure` | category, location, investigation, status, theatre |
| Vaccination | `PatientVaccine` | `due_date`, `record_date`, `route`, `prepared_by` |
| Billing revenue / cancelled | `Bill` | `date`, `active`, `bill_type`, `service FK`, `location`, `generator`, `payer` |
| Cash points / end-of-day | `Bill`, `PaymentMethod` | per-location/cashier sums |

### 1.3 Views → business rules

| View | Lines | Behavior |
|---|---:|---|
| `reports_home` | 15-127 | 8 aggregations + 7 hard-coded menu cards; **no branch scoping** |
| `visits_report` … `consultations_report` | 141-286 | POST filters, date range via `get_datetime_range(request, False)`, **no branch scoping** |
| Pharmacy reports | `pharmacy/views.py:519-580` | Branch-scoped location dropdowns; `can_access_reports` + pharmacy permission |
| Lab / Radiology / Procedures / Vaccination | see §5.5 of research | Location dropdowns; radiology/procedures branch scope commented out |
| Billing reports | `billing/views.py:664-852` | Revenue/cancelled use session `branch_id`; location filter marked `# fixme` |
| Exports | `billing/views.py:855-1178` | xlsxwriter streaming; JSON filters → one sheet per payment method |
| Generic export | `main/views.py:3264-3387` | Arbitrary field filters → xlsx; defaults `Bill` to active/debit |
| `new_request` | `medicalreport/views.py:91-108` | Inline formset, sets patient, saves → Bill + Queue via `save()` |
| `report_add_note` | 111-130 | Doctors only; hidden Quill HTML; sets `status='unapproved'`, note user/date |
| `report_approve_notes` | 141-150 | Doctors only; sets `approved` + approver/timestamp |
| `cancel_request` | 159-171 | `can_cancel`; sets cancelled fields → `save()` deactivates bill |
| `report_edit_notes` | 153-156 | **Broken** — returns `None` |

**Date parsing:** `get_datetime_range()` (`main/views.py:61-81`) expands `YYYY-MM-DD` to full-day
aware bounds; `get_date_range()` (`:84-101`) keeps both ends at midnight. Detail reports use the
former; pharmacy expiry/vaccination use the latter. This inconsistency must not be copied.

### 1.4 Templates → UI components (complete map)

**Shared conventions** (`templates/base.html`): global modals `#global-modal*`, `showLoader()`
(blockUI), `exportReport(filters, app, model, fields_map, …)` generic xlsx POST, patient select2
renderer, daterangepicker, shared paginator partial (`includes/paginator.html`). Canonical detail
report = `.filterForm` + hidden `start`/`stop` + `#reportrange` (Today/Yesterday/Last 7/30/This
month/Last month) + `.table-responsive` table + paginator + `#export-btn`; JS posts serialized
filters and swaps the table fragment.

**Dashboard** — `templates/report/index.html` (494 lines):
- GET-driven daterangepicker navigating to `?start=…&stop=…`
- Metric cards: Patients in Wait, Patient Visits, Patient Registrations, Expired Drugs, Low-Stock Drugs (lines 117-180)
- Category cards from `menu` (181-204); pharmacy attendance with progress bars + percentages (206-230)
- Two chart containers `#cash-points-collections`, `#revenue-by-category` with `json_script` payloads (232-271)
- amCharts4 `XYChart`/`ColumnSeries` with legend + ExportMenu (314-401); amCharts4 `PieChart` for revenue (403-486)

**Category index templates** — Bootstrap tabs with `data-remote` lazy panes, breadcrumb back to
reports home: `report/general/index.html` (6 tabs: visits, registrations, diagnoses, vitals,
admissions, consultations), `pharmacy/index.html` (4), `lab/index.html` (1), `radiology/index.html`
(1), `procedures/index.html` (1), `vaccination/index.html` (2), `billing/index.html` (6: revenue,
cash points, payments received, cancelled bills, cashier end-of-day, insurance enrollees).

**Detail templates** (filters → table → export):

| Template | Filters | UI notes |
|---|---|---|
| `general/visits.html` (222) | Clinic, status, date | Appointment rows |
| `general/registration.html` (209) | Plan, date | Insurance registrations |
| `general/diagnoses.html` (172) | Diagnosis select2, gender, date | Diagnosis rows |
| `general/vitals.html` (153) | Vital type, gender, abnormal, date | Vital rows |
| `general/admissions.html` (225) | Ward, status, outcome, date | Admission rows |
| `general/consultations.html` (253) | Clinic, specialty, status, doctor, date | PatientVisit rows |
| `pharmacy/expired-drugs.html` (214) | Location (`batch__location__id`) | BatchLine rows |
| `pharmacy/low-stock-drugs.html` (208) | Location | Drug rows |
| `pharmacy/overall-stock-drugs.html` (208) | Location | Drug rows |
| `pharmacy/requests-by-location.html` (236) | Location, status, plan, date | Location rows + counts |
| `lab/requests-report.html` (285) | Category, location, investigation, status, date | PatientLab rows |
| `radiology/requests-report.html` (281) | Category, location, investigation, status, date | Scan rows + request counts |
| `procedures/surgical-register.html` (237) | Theatre-is-null, theatre, category, date | PatientProcedure rows |
| `vaccination/due-vaccines.html` (187) | Vaccine select2, prepared status, overdue | Export shows "Not Implemented!" |
| `vaccination/dispensed-vaccines.html` (232) | Vaccine, route, date | Export "Not Implemented!" |
| `billing/revenue.html` (203) | Source/category, location, payment status, date | Location options filtered by `data-category` JS; custom xlsx POST |
| `billing/cash-points.html` (211) | Cashier select, cash point, date | Totals row |
| `billing/payments-received.html` (162) | Cashier, cash point, date | Custom fetch to wrong export endpoint |
| `billing/end_of_day_cashier_collections.html` (137) | Cashier dropdown of URLs, date | GET swap of `#content-area` |
| `billing/cancelled-bills.html` (206) | Source/category, location, status, cancellation date | Details modal + `?print=1` print |
| `billing/cancellation-details-modal.html` (90) | — | Modal body |
| `billing/cancellation-details-print.html` (197) | — | Standalone A4 print CSS, hospital header, auto-print |
| `billing/insurance-enrollees.html` (47) | — | Grouped tables by Group/Plan, "Primary only" alert |
| `billing/enrollees-list.html` (63) | — | Modal table + AJAX paginator |

**Medical report workflow UI:**

| Template | Components |
|---|---|
| `medicalreport/index.html` (120) | Tabs Pending / Awaiting Approval / Find Request; New Request modal; tab in `localStorage` |
| `medicalreport/requests.html` (246) | Patient select2, daterangepicker, table with status-driven actions (View/Print, Add Findings/Cancel, Approve), SweetAlert |
| `medicalreport/new-request.html` (200) | Dynamic inline formset (`data-formset-prefix`, "Order more"), exam select2, `AIM.submit` |
| `medicalreport/report-add-note.html` (77) | Modal with hidden `note` field + Quill editor (headers/bold/italic/underline/image/link) |
| `medicalreport/report-view-notes.html` (49) | Modal: note date/user/status/HTML, print only when approved, "Not approved" state |
| `medicalreport/print-note.html` (176) | Standalone invoice-style print with hospital header/logo, patient/plan, exam, `note|safe`, approval footer |
| `medicalreport/config/{index,services,templates,scans_*}.html` | DataTables service CRUD with price; templates/scans files are copy-paste from radiology (dead) |

### 1.5 Cross-module integration

- Feature flag: `/reports/` always on; `/medical-reports/` and its config URLs only when
  `medical-reports` in `Setting.get_solo().enabled_specialty_apps`. Sidebar/app tiles gated by flag
  + doctor/nursing permission; reporting tile gated by `can_access_reports`.
- Permission model: `can_access_reports` gates **only** the reports home; most detail views are
  `@login_required` only. Cancellation needs `can_cancel`; findings/approval need doctor privileges.
- `Bill.patientmedicalreport` links the request to finance; cancellation deactivates the bill.
- Patient merge reassigns `PatientReport.patient` (`main/forms.py:518`).
- HMO plan item search includes `item__medicalreport_object__name__icontains` (`main/views.py:1314-1317`).
- `MedicalReportResource` (GET-only) exposes catalog items + `default_price` to select2.
- No patient-profile tab lists medical reports; access is via the specialty menu/workflow tables.

### 1.6 Do **not** copy these Cynox defects

- Location filter on `medicalreport.views.medical_report_requests` uses non-existent `location__pk` → `FieldError`.
- `create_uid` assigned but model field is `create_user`; broken edit-note view returning `None`.
- Print view omits hospital `setting` context; view-notes template uses undefined `instance.can_edit` / `i`.
- `save()` drops `update_fields`/`force_insert`; package `bulk_create` bypasses bill/queue.
- `MedicalReportForm.save()` returns `None`.
- Pharmacy expired-drugs filter name mismatch (`batch__location__id` vs `location_id`).
- Billing revenue location filter `# fixme`; several service-FK branches commented out.
- Generic export receives invalid arbitrary filter names; export endpoints unauthenticated.
- Payments Received export points at the credit-only revenue endpoint → wrong dataset.
- Cancellation reason lookup dereferences nullable FKs → `RelatedObjectDoesNotExist`.
- Duplicate action dropdown, dead select2 initializers, commented-out date filters, misspelled
  `#daterangepciker`, two amCharts versions loaded at once.
- Quill HTML rendered with `|safe` and no server-side sanitization.

---

## 2. Current state of our EMR reports page

### 2.1 What exists

| Layer | Files | State |
|---|---|---|
| Controller | `app/Http/Controllers/ReportController.php` (717 lines) | 12 methods |
| Routes | `routes/web.php:175-188` | 12 GET routes under `app.reports.*`, prefix `/app/reports` |
| Views | `resources/views/reports/**` | 10 Blade pages (index + 9 detail pages) |
| Exports | `ReportController::exportRevenue()`, `::exportCashierEndOfDay()` | 2 streamed CSV responses |
| Charts | Chart.js from CDN in `general.blade.php`, `revenue.blade.php`, and other pages | Per-view inline `<script>`; no shared component |
| Toolkit installed | `maatwebsite/excel ^3.1`, `arielmejiadev/larapex-charts ^2.1` | Both **unused by reports** (only `ServiceItemCostExport` uses Excel) |
| Navigation | `layouts/partials/sidebar.blade.php:310-318` | `@if($settings->show_reports) @can('read-report')` |
| Tests | none | Zero report tests |

**Controller methods** (all GET): `index`, `general`, `radiology`, `laboratory`, `pharmacy`,
`billing`, `radiologists`, `revenue`, `cashpointRevenue`, `cashierEndOfDay`, `exportRevenue`,
`exportCashierEndOfDay`.

**View inventory:**

| View | UI components |
|---|---|
| `index.blade.php` (199) | 6 category cards (icon/avatar/colour), Quick Stats card with **inline DB queries in Blade** (`CheckIn`, `Payment`, `Patient`) |
| `general.blade.php` (165) | GET date filter, Print button (`window.print()`), 4 summary cards, Chart.js pie (gender) + line (daily check-ins) |
| `radiology.blade.php`, `laboratory.blade.php` | Totals + status/priority/test distribution tables and Chart.js charts |
| `pharmacy.blade.php` | Request statuses + inventory (low stock, expired, near expiry, stock by store, dispensing) — several in-memory `map()`/`groupBy()` over full tables |
| `billing.blade.php` | Totals, billings by service, payments by method (dual name/ID handling), daily revenue chart |
| `radiologists.blade.php` | Profile counts, earnings by status, per-radiologist performance, daily reports |
| `revenue.blade.php` (317) | 4-tab nav, 6-field filter form, date validation alert, Export link, total card, daily bar chart, method doughnut, by-method/by-cashpoint/by-service tables, empty state |
| `cashpoint-revenue.blade.php` | Per-cashpoint totals, daily breakdown, method breakdown tables + chart |
| `cashier-end-of-day.blade.php` | Date/cashpoint/cashier filters, cashier summary, transaction table, method breakdown, CSV export |

**Routes** (`routes/web.php:175-188`):

```
GET /app/reports/                       app.reports.index
GET /app/reports/general                app.reports.general
GET /app/reports/radiology              app.reports.radiology
GET /app/reports/laboratory             app.reports.laboratory
GET /app/reports/pharmacy               app.reports.pharmacy
GET /app/reports/billing                app.reports.billing
GET /app/reports/radiologists           app.reports.radiologists
GET /app/reports/revenue                app.reports.revenue
GET /app/reports/cashpoint-revenue      app.reports.cashpoint-revenue
GET /app/reports/cashier-end-of-day     app.reports.cashier-end-of-day
GET /app/reports/revenue/export         app.reports.revenue.export
GET /app/reports/cashier-end-of-day/export  app.reports.cashier-end-of-day.export
```

No middleware beyond the outer authenticated group — `show_reports`/`read-report` only hide the
sidebar link; any authenticated user can hit the URLs and both export endpoints.

### 2.2 Data relations behind the reports

| Model / table | Columns used by reports | Relations / conventions |
|---|---|---|
| `Billing` | `amount`, `service`, `branch_id`, `status` (`STATUS_PAID`), `paying_amount` via Payment, `bill_ref`, `payment_method` | Unsettled via `query()->unsettled()`; **legacy `user_id` = patient id** in some flows; in-flight overhaul |
| `Payment` | `billing_id`, `paying_amount`, `payment_method` (**name string OR numeric ID**), `cashpoint_id`, `user_id` (cashier), `created_at` | `join('billings', 'payments.billing_id', '=', 'billings.id')` for branch scoping; `paymentMethod` relation |
| `CheckIn` | `check_in_date`, `branch_id` (BranchAware) | Used for visit counts |
| `Patient` | `created_at`, `gender`, `branch_id` | BranchAware |
| `LabRequest` | `created_at`, `status` (`Pending`/`Completed`), `priority`, `test_id`, `branch_id` | `test()` relation |
| `RadiologyRequest` | same + `radiology_test_id` | `test()` relation |
| `DrugRequest` | `created_at`, `status` (pending/packaged/done/cancelled/dispensed), `quantity`, `generic_id` | `generic()` relation |
| `Drug`, `DrugBatch` | `is_active`, `threshold`, `expiry_date`, `quantity`, `drug_id`, `store_id`, `price` | Low-stock computed in PHP over all drugs; N+1 risk |
| `RadiologistProfile`, `RadiologistEarning` | `is_active`, `amount`, `status` (paid/pending), `user_id` | `user()`, `earnings()` |
| `CashPoint`, `PaymentMethod`, `Branch`, `User` | `name`, `id`, `firstname`, `lastname` | Dropdown data |
| `DialysisSession`, `AntenatalEnrollment`, `DentalRecord`, `OphthalmologyRecord`, `Admission`, `Consultation` | — | **Not represented in reports at all** |

Branch scoping today: `general()` uses `withoutGlobalScopes()` only for super-admin `branch_id`;
`revenue()`, `cashpointRevenue()`, `cashierEndOfDay()`, `exportRevenue()` scope via
`billings.branch_id = session('active_branch_id')`; pharmacy/radiology/laboratory/billing/radiologists
pages are **unscoped**.

### 2.3 Gaps versus Cynox's reports pages

- No report-domain models or clinical report-request workflow (`Report` / `PatientReport`, status
  pending → unapproved → approved / cancelled, four staff roles, print/approval).
- No category tabs/lazy detail pages: each department is one aggregated page; no visits,
  registrations, diagnoses, vitals, admissions, consultations, surgical register, vaccination,
  cancelled-bills, or insurance-enrollee detail reports.
- No shared filter/date presets, pagination, or DataTables; no reusable table/export components.
- Only 2 CSV exports; no Excel (xlsx) exports, no generic export helper, no print layouts beyond
  `window.print()`.
- No patient/disease registers, service utilisation, staff performance beyond radiologists,
  queue/appointment reports, custom report builder, saved/scheduled reports, or approval/sign-off.
- No report tests, no route permission middleware, no date-range validation outside `revenue()`.
- Charts duplicated inline; both Chart.js (CDN) and installed Larapex Charts unused consistently.

### 2.4 Structural risks

1. **Unauthorised access:** exports and every report URL are open to any authenticated user.
2. **Inconsistent branch scoping:** financial reports scope via session, others don't; super-admin
   `withoutGlobalScopes()` may expose cross-branch clinical data unintentionally.
3. **Dual `payment_method` representation** repeated in ~8 places — any in-flight billing change
   can silently break method grouping.
4. **Query/N+1 problems:** `pharmacy()` loads full `Drug`/`DrugBatch`/`DrugRequest` sets into memory;
   `general()` and `index.blade.php` inline queries bypass the controller.
5. **No date parsing centralisation:** raw strings compared with `whereBetween` in revenue/export
   while other pages pass Carbon objects; timezone and end-of-day semantics differ.
6. **Export/filter coupling:** export routes reimplement the revenue query independently — drift
   between displayed and exported datasets is likely (same class of bug as Cynox's Payments Received).
7. **In-flight billing work:** `unsettled()` / `STATUS_PAID` changes are uncommitted; report queries
   must be updated with them, not around them.

### 2.5 Patterns to reuse

- `App\Exports\ServiceItemCostExport` — `FromQuery`/`WithHeadings`/`WithMapping`/`WithTitle`/
  `ShouldAutoSize` template for Excel exports.
- `ReportController::revenue()` / `cashierEndOfDay()` — working join + branch-scope + filter pattern.
- `AdmissionController` transaction/`lockForUpdate()` patterns for the report-request workflow.
- `CheckInController::storeCharting()` + `ServiceRequestHandler` + `BillingService::createCharge()`
  for clinical service charges (medical reports can reuse this instead of Cynox's `save()` hook).
- `layouts/partials/global-modal.blade.php`, `resources/views/livewire/**` repeater patterns
  (`LabRequestForm` `rows[]`), `tonysm/rich-text-laravel` for Quill-like findings.
- `@if($settings->show_*) @can('read-*')` sidebar pattern; `BranchSettingsService::$overridable`
  for new feature flags.
- Permission seeds (`read-report`, `create-*`, etc.) via Spatie.

---

## 3. Target design in our EMR

### 3.1 Guiding principles

1. **One query layer.** A `ReportQuery` registry maps a report key to its base query, allowed
   filters, columns, and export class. No filter names are passed straight to Eloquent.
2. **One date parser, one scope rule.** `ReportFilter::fromRequest()` builds validated dates with
   explicit start/end-of-day bounds and a single `applyBranchScope()` used by **all** reports.
3. **Extend the existing reports page**, don't fork it: same routes and view directory, upgraded
   incrementally with shared Blade components / Livewire.
4. **Add a real medical-report workflow** with explicit status transitions and side effects via
   `BillingService` and the existing queue/notification mechanism, not model `save()`.
5. **Authorise every report and export** with `read-report` (+ dedicated medical-report permissions).
6. **One chart/export stack (confirmed):** build Livewire filter/table components with the
   installed Larapex Charts + Maatwebsite Excel (keep CSV where already promised); remove the
   per-view CDN Chart.js scripts.

### 3.2 Data model additions

**New report-domain tables (Phase 4):**

| Table / model | Columns |
|---|---|
| `medical_report_catalog` / `MedicalReportCatalog` | `name`, `description`, `service_item_id` (nullable FK), `active`, `branch_id`?, timestamps. `defaultPrice()` via `ServiceItemCost` private plan — mirror Cynox but handle missing/duplicate tariffs |
| `patient_medical_reports` / `PatientMedicalReport` | `patient_id`, `report_id`, `note` (rich text), `status` enum(`pending`,`unapproved`,`approved`,`cancelled`) default `pending`, `created_by_id`, `add_note_by_id`, `add_note_at`, `approved_by_id`, `approved_at`, `cancelled_by_id`, `cancelled_at`, `bill_ref`, `branch_id`, timestamps, SoftDeletes |
| `billings` (amend) | nullable `patient_medical_report_id` alongside existing service FKs (coordinate with billing overhaul) |

State machine: `pending → unapproved` (findings added) `→ approved`; any non-terminal state
`→ cancelled`. Cancellation voids the linked bill. Approval is doctor-only; findings are
doctor-only; creation is doctor/nursing/front-desk.

**Optional later:** `saved_reports` (owner, key, label, filters JSON, is_default) and
`scheduled_reports` (frequency, recipients) — open questions Q4.

### 3.3 Reports page UI map

| Cynox template / concept | EMR target |
|---|---|
| `report/index.html` dashboard | `resources/views/reports/index.blade.php` upgraded: date preset bar + metric cards + Larapex charts (cashpoint collections, revenue by category) + category cards + pharmacy attendance bars. Move Quick Stats queries into `ReportController::index()` |
| `report/<category>/index.html` tab shells | Tab nav on each department page (`general`, `billing`, `pharmacy`, …) using existing Bootstrap 5 nav-tabs; no `data-remote` hacks |
| `general/{visits,registration,diagnoses,vitals,admissions,consultations}.html` | New `Livewire\Reports\General\*` table components on `reports.general` tabs — data from `Appointment`, `Patient`, `PatientDiagnosis`/`Diagnosis`, `VitalReading`, `Admission`, `Consultation` |
| `pharmacy/*` detail reports | Extend `reports.pharmacy` with low-stock/expired/stock-by-store/requests-by-location tables via shared `ReportTable` component; keep current aggregates |
| `lab/requests-report.html`, `radiology/requests-report.html` | Add detail tables to the lab/radiology pages; filters: category, test, status, location, date |
| `procedures/surgical-register.html`, `vaccination/*` | New report pages/tabs once those datasets are exposed |
| `billing/revenue.html`, `cash-points.html`, `payments-received.html` | Keep/rework existing `revenue`, `cashpoint-revenue`, `billing` pages using shared filter bar + Larapex charts + Excel export |
| `billing/cancelled-bills.html`, modal, print | New `reports.billing.cancelled` page with details modal + standalone print Blade (`settings` passed explicitly) |
| `billing/insurance-enrollees*.html` | New enrollee groups/list pages fed by `HmoPlan`/`ServiceItemCost`/enrollment models |
| `medicalreport/index.html` + `requests.html` | New `Livewire\MedicalReports\RequestList` with Pending / Awaiting Approval / Find Request tabs, patient + date filters, status actions |
| `medicalreport/new-request.html` | `Livewire\MedicalReports\NewRequest` modal with `rows[]` dynamic repeater (multiple exams per request) |
| `medicalreport/report-add-note.html` | `Livewire\MedicalReports\AddNote` modal using `rich-text-laravel` (sanitise HTML server-side before storage) |
| `medicalreport/report-view-notes.html`, `print-note.html` | `ViewNotes` modal + printable `medical-reports.print` Blade with hospital settings passed explicitly |
| `medicalreport/config/services.html` | `Livewire\Settings\MedicalReportCategories` CRUD with tariff via `ServiceItemCost` |

Shared UI components to add under `resources/views/components/reports/`:
`filter-bar.blade.php` (date presets, branch select for super-admin, department selects),
`summary-card.blade.php`, `chart-card.blade.php`, `report-table.blade.php` (sortable headers,
paginator, empty state), `export-button.blade.php`, `print-header.blade.php`.

### 3.4 Routes / permissions / feature flag

- Wrap the `reports` group in `permission:read-report`; keep exports inside the group.
- Add dedicated report routes for cancelled bills, insurance enrollees, and general detail tabs.
- Add `medical-reports` routes + middleware: `read-medical-report`,
  `create-medical-report`, `update-medical-report`, `approve-medical-report`,
  `cancel-medical-report`; config pages additionally `read-settings`.
- Add `show_medical_reports` to `SystemSettings`/`BranchSettings` (casts/fillable,
  `BranchSettingsService::$overridable`, settings UI) and gate sidebar item with
  `@if($settings->show_medical_reports) @can('read-medical-report')`.
- Seed the new permissions and add them to relevant roles.

### 3.5 Query / export architecture

- `App\Support\Reports\ReportFilter`: `start`, `end`, `branchId`, `filters[]`; `fromRequest()`;
  `dateRange()` returning Carbon start-of-day/end-of-day; `applyBranch($query, $column)`.
- `App\Services\Reports\ReportRegistry`: `get(key)` → `baseQuery()`, `columns()`, `exportClass()`,
  `view()`; each report owns one query used by both page and export.
- `App\Exports\Reports\*`: one `FromQuery` class per report (with `WithHeadings`, `WithMapping`,
  `WithTitle`, `ShouldAutoSize`, and `branch_name` column for super-admin).
- Replace `Payment::payment_method` dual lookup with a single resolver used by page + export;
  normalise at write time in a later migration (coordinate with billing work).
- Printable reports: standalone Blade with `@media print` CSS; always pass `SystemSettings`/
  branch header data from the controller.

### 3.6 Charts

Use Larapex Charts components with server-side datasets from the controller (or a Livewire
property). Dashboard: bar (cash-point collections), pie (revenue by category). Department pages:
line/bar for daily trends, doughnut for status/method mix. Remove CDN Chart.js includes once all
pages are migrated; keep one shared chart partial.

---

## 4. Implementation phases

### Phase 0 — Coordination & safety (no schema changes)
- Confirm/commit/freeze billing work; snapshot `database/database.sqlite`; baseline `migrate --pretend` + `test`.
- Settle Q5 before Phase 2 and Q6/Q7 before Phase 4; preserve in-flight `Billing` API changes.
- Acceptance: clean baseline.

### Phase 1 — Foundation & safety
- Add `permission:read-report` to report routes/exports; seed permissions.
- Add `ReportFilter`, `ReportRegistry`, `applyBranchScope()`, one date parser.
- Move `index.blade.php` inline queries into `ReportController::index()`.
- Add shared Blade components; migrate `index` + `general` to them; Larapex charts; fix date validation.
- Acceptance: all report URLs authorised; identical branch/date semantics on index + general; tests pass.

### Phase 2 — Departmental detail reports
- General tabs (visits, registrations, diagnoses, vitals, admissions, consultations) from existing models.
- Lab/radiology/pharmacy detail tables; shared filter bar + pagination.
- Acceptance: each department page has a detail table reconciling with its summary card.

### Phase 3 — Financial reports & exports
- Rework billing/revenue/cashpoint/cashier pages on the shared query layer.
- Add cancelled-bills page + details modal + print; insurance enrollees list.
- Laravel Excel exports for every detail report; CSV parity for existing endpoints.
- Acceptance: exported totals equal displayed totals; exports branch-scoped and authorised.

### Phase 4 — Medical report workflow (model + UI)
- Migrations/models for catalog + patient reports + `billings.patient_medical_report_id`.
- `MedicalReportService` state machine with confirmed auto-billing: `BillingService::createCharge()`
  on create and void on cancel; queue/notification hook.
- Livewire request list, new request, add note (rich text + sanitisation), view notes, approve, cancel, print; settings CRUD.
- Feature flag + permissions + sidebar.
- Acceptance: request → findings → approve → print and cancel → bill voided, all authorised and tested.

### Phase 5 — Coverage & polish (later)
- Dental/ophthalmology/antenatal/dialysis/utilisation reports; remove dead code and remaining
  Chart.js scripts; performance indexes.
- Saved/scheduled reports and a custom report builder are **deferred** — only start a new phase if
  explicitly requested later.

Testing is embedded in each phase; see §5.

---

## 5. Testing strategy

- `tests/Feature/Reports/AuthorizationTest.php` — every report URL and export requires `read-report`; medical-report endpoints require the dedicated permission.
- `tests/Feature/Reports/DateAndBranchScopeTest.php` — one parser (full-day bounds), branch isolation for super-admin vs branch user, invalid date order rejected.
- `tests/Feature/Reports/RevenueReportTest.php` — filters (cashpoint, method, service, branch) produce same totals on page and export; payment-method name/ID resolution; no double counting.
- `tests/Feature/Reports/GeneralReportsTest.php` — patients/check-ins/diagnoses/vitals/admissions/consultations counts and tables match seeded fixtures.
- `tests/Feature/Reports/ExportTest.php` — `Excel::toArray()` headings/mapping/branch column; streamed CSV headers.
- `tests/Feature/MedicalReports/WorkflowTest.php` — create → findings → approve → print; cancel voids bill; invalid transitions and cross-branch IDs rejected; role checks.
- `tests/Unit/Reports/ReportFilterTest.php` — date range parsing, filter whitelist, registry lookups.
- Run `php artisan test --filter=Reports --filter=MedicalReports`; assert no regression in billing tests.

## 6. Risks & mitigations

| Risk | Mitigation |
|---|---|
| Billing/HMO API changes mid-build | Phase 4 gated; use `BillingService`; single payment-method resolver |
| Breaking existing report bookmarks | Keep route names/paths; add tabs/pages additively |
| Cross-branch data leaks | Central `applyBranchScope()` used by every query and export; tests per role |
| Filter/export drift | One `ReportRegistry` query for both; no duplicated where clauses |
| N+1 / full-table scans in pharmacy/inventory | Move aggregation into SQL with `whereBetween`/`groupBy`; add indexes |
| Rich-text XSS in findings | Sanitise on save (rich-text-laravel/HTMLPurifier) and escape on print |
| Chart/export library churn | Use installed packages only; no new CDN dependency |
| Feature-flag interaction | Follow `SettingsController`/`LicenseService` toggle guards |

## 7. Decisions & open questions

**Decided (owner, 2026-11-18):**
- Livewire + Larapex Charts for the reports page; shared Blade components replace per-view scripts.
- First release = reports page + departmental detail + exports + medical-report workflow
  (Phases 1–4). Phase 5 covers further specialty registers and polish.
- Medical reports auto-charge through `BillingService`; cancellation voids the bill.
- Saved/scheduled reports and custom report builder are deferred (out of scope for now).

**Decided (owner, 2026-11-19):**
- **Q5 — Detail-table scope in Phase 2:** general + lab + radiology + pharmacy only; the
  vaccination/surgical-register reports stay in Phase 5 (completed in Phase 2 commit).
- **Q6 — Queue integration:** reuse the existing patient-facing queue (`QueueEntry` via
  `QueueService::queueServiceRequest()`) with a new `medical_report` service type, and send a
  Laravel **database** notification (`MedicalReportNotification`) to users who hold the
  `approve-medical-report` permission. The queue line is closed/cancelled when the report is
  approved or cancelled. No new generic queue/notification system is introduced.
- **Q7 — Print branding:** add a dedicated clinical-report print layout
  (`resources/views/medical-reports/print.blade.php`) with the hospital logo/name/address from
  `SystemSettings`, rather than reusing `billing/invoice.blade.php`.

---

## Appendix A — Cynox → EMR relation mapping quick reference

| Cynox | EMR now | EMR target |
|---|---|---|
| `report` app (no models) | `ReportController` + 10 views | `ReportRegistry` + `ReportFilter` + shared components |
| `medicalreport.Report` | — | `MedicalReportCatalog` (+ ServiceItem tariff) |
| `medicalreport.PatientReport` | — | `PatientMedicalReport` (status machine) |
| `REQUEST_STATUS` | — | enum `pending/unapproved/approved/cancelled` |
| 4 staff roles (create/add-note/approve/cancel) | — | 4 nullable `*_by_id` + `*_at` columns |
| `Bill.patientmedicalreport` | — | nullable `patient_medical_report_id` on `billings` |
| `Queue(group='medicalreport', record_id)` | — | queue/notification hook in `MedicalReportService` |
| `get_datetime_range` / `get_date_range` | raw `whereBetween` strings/Carbon mix | one `ReportFilter::dateRange()` |
| amCharts4 dashboard | Chart.js CDN per view | Larapex Charts shared component |
| xlsxwriter / generic `exportReport` | 2 streamed CSVs | Laravel Excel per report + CSV parity |
| `can_access_reports` on home only | `read-report` hides sidebar only | `permission:read-report` on routes + exports |
| `medical-reports` special_apps flag | none | `show_medical_reports` setting + sidebar gate |

## Appendix B — Reports-page route checklist (parity)

Current: index, general, radiology, laboratory, pharmacy, billing, radiologists, revenue,
cashpoint-revenue, cashier-end-of-day, revenue.export, cashier-end-of-day.export.

Add: general detail tabs (visits, registrations, diagnoses, vitals, admissions, consultations),
lab/radiology detail, surgical register, vaccination due/dispensed, cancelled bills (+ details
modal + print), insurance enrollees (+ list), medical reports (index, requests, new, add note,
view notes, approve, cancel, print, config services), and one export route per report.
