# Insurance Biller + Admissions — Screen & Template Port Plan

Companion to `docs/plans/insurance-admissions-plan.md` (phases A–F, schema + engine).
This document is the **view/template spec**: for every cynox (Django) screen we list the
Laravel route, controller/Livewire method, Blade path, partials, columns, buttons, modals,
form fields and JS behaviour — so each screen can be built file-by-file.

---

## 0. Conventions we reuse (emr "house style")

| Concern | emr mechanism | cynox equivalent |
|---|---|---|
| Modal open | `<a href="#" data-bs-toggle="modal" data-bs-target="#global-modal" data-url="{{ route(...) }}">` — `layouts/app.blade.php:~200` GETs `data-url` into `.modal-content` of `#global-modal` | `<a data-toggle="modal" data-target="#global-modal" data-remote="...">` |
| Modal size | loader auto-picks `modal-xl` for URLs containing `findings`; otherwise add `data-size="xl"`
| Modal form submit | `<form method="POST" data-modal-form>` + global handler → closes modal, shows `notify` toast, optional `data-refresh` / `data-reload` | `submitData()` helper |
| Notifications | `$this->dispatch('notify', ['type'=>'success','message'=>...])` or `window.dispatchEvent(new CustomEvent('notify',{detail:{...}}))` | `toastr` |
| Filter bar | `resources/views/billing/partials/filter-bar.blade.php` (auto-submit GET form, AJAX swap of `cfg.targets`, `#filter-loader`, `#filter-reset`, `#filter-total`) | `processFilter()` |
| Pagination | Laravel `$paginator->links()` inside a card footer | `includes/paginator.html` |
| Tabs inside a page | Bootstrap `nav-tabs` + `?status=` query param (see `admissions/index.blade.php`) or nested routes that return partials for AJAX (`drug-requests/tab/*`) | separate template includes |
| In-profile tabs | Livewire components (`<livewire:admissions.nursing-tasks :admission="$admission"/>`) for stateful tabs, plain partials for read-only | `includes/*.html` |
| Permissions | `@can('read-billing')`, `@can('read-admission')`, `@can('read-settings')`; route groups wrap in `middleware('permission:...')` | (none in cynox) |
| Branch scoping | automatic via `BranchAware` + `BranchScope`; never expose branch selector in these screens | n/a |
| Money | `number_format($x, 2)`; currency from `SystemSettings` | `{{ x|floatformat:2 }}` |

Global modal contract to add to `layouts/app.blade.php` loader (phase B, step 1):
- honour `data-size` (`sm|lg|xl|fullscreen`) on the trigger;
- after `POST` from a form with `data-modal-form`, read `X-Notify` response header / JSON
  `{notify:{...}, redirect:...}` and act on it.

---

## 1. Route map (new routes, grouped by cynox URL)

All under the existing `Route::group(['prefix'=>'app','as'=>'app.','middleware'=>[...]])`.

```php
// --- Insurance biller (cynox billing/*) ---
Route::prefix('insurance')->name('insurance.')->middleware('permission:read-billing')->group(function () {
    Route::get('/',            [InsuranceBillingController::class,'index'])->name('bills');              // insurance-bills.html (tab default)
    Route::get('awaiting-review',[InsuranceBillingController::class,'awaitingReview'])->name('reviews'); // to-reviews-bills
    Route::get('debtors',      [InsuranceBillingController::class,'debtors'])->name('debtors');         // insurance-debtors.html
    Route::post('bulk',        [InsuranceBillingController::class,'bulk'])->name('bulk');               // select all + Add to Invoice / Cancel
    Route::get('bills',        [InsuranceBillingController::class,'billsFragment'])->name('bills.fragment'); // patient-bills.html (modal/fragment)
    Route::get('{billing}/authorize', [InsuranceBillingController::class,'authorizeForm'])->name('authorize');   // credit-transfer--authorization.html
    Route::post('{billing}/authorize',[InsuranceBillingController::class,'authorize'])->name('authorize.store');
    Route::get('{billing}/transfer',  [InsuranceBillingController::class,'transferForm'])->name('transfer');
    Route::post('{billing}/transfer', [InsuranceBillingController::class,'transfer'])->name('transfer.store');
    Route::post('{billing}/cancel',   [InsuranceBillingController::class,'cancel'])->name('cancel');
    Route::post('{billing}/amount',   [InsuranceBillingController::class,'editAmount'])->name('edit-amount');
});

// --- Plan invoices (cynox plan-invoices.html / print-invoice.html) ---
Route::prefix('billing/sponsors')->name('billing.sponsors.')->middleware('permission:read-billing')->group(function () {
    Route::get('/',            [SponsorBillingController::class,'index'])->name('index');          // existing view
    Route::get('plan/{plan}/invoices', [SponsorBillingController::class,'invoices'])->name('invoices'); // plan-invoices modal body
    Route::post('plan/{plan}/invoices',[SponsorBillingController::class,'storeInvoice'])->name('invoices.store');
    Route::post('plan/{plan}/invoices/{invoice}/add', [SponsorBillingController::class,'addBills'])->name('invoices.add');
    Route::post('plan/{plan}/invoices/{invoice}/remove', [SponsorBillingController::class,'removeBill'])->name('invoices.remove');
    Route::post('invoices/{invoice}/issue', [SponsorBillingController::class,'issue'])->name('invoices.issue');
});
// existing: billing/sponsors/invoice (generate by period), billing/sponsors/invoice/{invoice} (print)

// --- Fee-for-service (sponsor) payment, cynox payment.html "Fee For Service" tab ---
Route::get('billing/sponsors/{plan}/payment',  [SponsorPaymentController::class,'create'])->name('billing.sponsors.payment');
Route::post('billing/sponsors/{plan}/payment', [SponsorPaymentController::class,'store'])->name('billing.sponsors.payment.store');
Route::get('billing/sponsors/{plan}/receipt/{payment}', [SponsorPaymentController::class,'receipt'])->name('billing.sponsors.payment.receipt');

// --- Admission extra screens (cynox requests.html / beds.status / assign-bed / history / certificate) ---
Route::get('admissions/requests',   [AdmissionController::class,'requests'])->name('admissions.requests');
Route::get('admissions/beds',       [AdmissionController::class,'beds'])->name('admissions.beds');
Route::post('admissions/{admission}/assign-bed', [AdmissionController::class,'assignBed'])->name('admissions.assign-bed');
Route::get('admissions/{admission}/assign-bed',  [AdmissionController::class,'assignBedForm'])->name('admissions.assign-bed.form');
Route::get('admissions/{admission}/history',     [AdmissionController::class,'history'])->name('admissions.history');
Route::get('admissions/{admission}/certificate', [AdmissionController::class,'certificate'])->name('admissions.certificate');
Route::post('admissions/{admission}/discharge',  [AdmissionController::class,'discharge'])->name('admissions.discharge');
Route::post('admissions/{admission}/critical',   [AdmissionController::class,'setCritical'])->name('admissions.critical');
Route::get('admissions/{admission}/bills',       [AdmissionController::class,'billsTab'])->name('admissions.bills');
Route::get('admissions/{admission}/fluid-chart', [AdmissionController::class,'fluidChart'])->name('admissions.fluid-chart');
Route::post('admissions/{admission}/fluid-chart',[AdmissionController::class,'storeFluidEntry'])->name('admissions.fluid-chart.store');
```

Deliberate deviations:
- cynox `billing/index.html` tab shell is **not** rebuilt; the existing `app.billing.index`
  (patient debtors) stays, and we add a sibling top tab strip `Insurance` that links to the
  new `insurance.*` screens.
- `admissions/index.html`'s 8 tabs become: **Active, Discharged, Requests, Bed Status** as
  page tabs; Treatment-sheets/Nursing reports stay inside the admission profile.

---

## 2. Screen specs

### S1 — Insurance Bills (`insurance-bills.html`)
- **Route** `GET app/insurance` → `InsuranceBillingController@index`
- **View** `resources/views/insurance/bills.blade.php`
- **Layout**: page header card (title "Insurance Bills", right: *Add to Invoice* dropdown,
  *Cancel selected* danger button, count badge) + `@include('insurance.partials.tabs')` +
  `@include('billing.partials.filter-bar')` (extended for plan) + `@include('insurance.partials.bills-table')`.
- **Filter bar** (reuse `billing/partials/filter-bar.blade.php`, add two selects):
  | field | control | source |
  |---|---|---|
  | Plan | select2 `plan_id` | `HmoPlan::where('is_insurance',1)->orderBy('name')` |
  | Transaction type | select `transaction_type` (`insurance-credit`, `self-pay`, `deposit`) | constant list |
  | Date range | daterangepicker → `start`/`stop` hidden inputs | default: first of month → today |
  | Page | hidden from paginator | — |
- **Table** (columns verbatim):
  `[☐ select-all + dropdown]` | Date | Service | Insurance Plan | Patient | Amount | `*` (kebab)
  - row checkbox → `input[name="billing_ids[]"]`
  - kebab items: **Authorize Transaction** (opens S3 modal), **Transfer Bill**, **Edit Amount**
    (inline modal), **Cancel Bill** (SweetAlert confirm → POST `insurance.cancel`).
  - Admin-only kebab items gated `@role('admin')`.
- **Header dropdown**: Select all page / Unselect all / Add to Invoice (POST
  `insurance.bulk` with `action=invoice`) / Cancel selected (`action=cancel`, admin).
- **Partial** `resources/views/insurance/partials/bills-table.blade.php` — takes `$billings`,
  `$mode` (`insurance|review|admission`); reused by S2 and by `admissions/{id}/bills`.
- **Controller `index`**: `Billing::query()->insurance()->unsettled()->with(['patient.user','plan'])
  ->when(request('plan_id'))…->when(request('start'), fn($q)=>$q->whereDate('created_at','>=',…))
  ->orderByDesc('created_at')->paginate(50)`. AJAX request (header `X-Requested-With`) returns
  only the table partial; the filter bar writes it into `cfg.targets`.
- **Needs (phase B)**: `Billing::scopeInsurance()` already exists; add
  `authorization_number`, `is_approved`, `is_transferred` columns (phase C migration).

### S2 — Bills Awaiting Review (`to-reviews-bills`)
- **Route** `GET app/insurance/awaiting-review` → `InsuranceBillingController@awaitingReview`
- **View** `resources/views/insurance/reviews.blade.php` — same shell as S1, `$mode='review'`,
  table adds **Approve** primary button per row (`POST insurance.authorize` with
  `review=0`) and shows `authorization_number` column when present.
- **Rule** (from phase C): `is_approved = false` bills are excluded from S1 queries.

### S3 — Authorize / Transfer modal (`credit-transfer--authorization.html`)
- **Trigger**: S1 kebab "Authorize Transaction" → `data-bs-target="#global-modal"`,
  `data-url="{{ route('app.insurance.authorize', $billing) }}"`, `data-size="lg"`.
- **View** `resources/views/insurance/modals/authorize.blade.php` (fragment, no `@extends`)
- **Header**: patient name + service + amount; ratio of cover from plan.
- **Fields**:
  | name | control | notes |
  |---|---|---|
  | `payer_id` | select2, patient's active plans (`$patient->plans`) | preselected current plan |
  | `amount` | number, default `billing->insurance_pays` | label "Total Due Amount" |
  | *(live)* | read-only "Difference" span | `JS: amount - insurance_pays`; red if >0 |
  | `authorization_number` | text (required on transfer) | cynox: `auth_code` |
  | `review` | checkbox "Review Later" | true ⇒ `is_approved=0`, status stays `unpaid` |
- **Footer**: *Cancel* / *Transfer* (POST `app.insurance.transfer.store`) / *Authorize*
  (POST `app.insurance.authorize.store`).
- **Transfer semantics** (phase C): copies bill's plan/amount split to `payer_id`, writes
  difference into `written_off_amount`, sets `is_transferred=1`, `transferred_at`; patient
  portion recomputed. Authorization writes `authorization_number` + `is_approved`.
- **JS**: daterangepicker not required; number inputs `keyup` recompute difference.

### S4 — Insurance Debtors (`insurance-debtors.html`)
- **Route** `GET app/insurance/debtors` → `InsuranceBillingController@debtors`
- **View** `resources/views/insurance/debtors.blade.php`
- **Table**: Insurance Plan | Issued | Billed | Paid | Credit Balance | `*`
  - `*` → **Fee For Service** → opens S10 payment modal prefilled `plan_id`.
  - `*` → **View Invoices** → opens S6 plan-invoices modal.
- **Query**: group `billing` by `plan_id` (`SUM(insurance_pays)`, `SUM(paid_total)`), minus
  `sponsor_payments` allocated per plan (phase D).

### S5 — Patient Bills fragment (`patient-bills.html`)
- **Used in**: patient profile billing tab, admission profile Bills tab, and as the body of
  the "Invoices" modal from S4.
- **Route** `GET app/insurance/bills` (`?patient_id=&admission_id=`) → `@billsFragment`
- **View** `resources/views/insurance/partials/patient-bills.blade.php`
- **Filter bar (compact, POST-free, GET)**: transaction_type | payer_id | category | paid
  (yes/no/all) — implemented as a small select row above the table (not the full filter-bar).
- **Buttons above table**: `Deposit`, `Payment`, `Misc. Bill`, `Invoices`, `Print mini receipt`.
- **Columns**: `[dropdown+☐]` | Date | Service | Quantity | Credit | Debit | Payer | `*`
  - `*`: Transfer Credit to Payer / Print Payment Receipt / Apply Deposit / Details /
    Edit Amount / Cancel.
- **Reuse**: `PaymentController@paymentForm` builds `resources/views/billing/payment.blade.php`;
  reuse that for **Payment** and **Deposit** (existing modal), only adding the payer column.

### S6 — Plan Invoices modal (`plan-invoices.html`)
- **Trigger**: from S4 "View Invoices", from `billing/sponsors` plan row "Invoices".
- **Route** `GET app.billing.sponsors.plan/{plan}/invoices` → `@invoices` (modal body)
- **View** `resources/views/billing/sponsors/partials/plan-invoices.blade.php`
- **Content**:
  - table of invoices: `[radio invoice_id]` | Invoice No | Date | Period | Status badge |
    Amount | *Print* (link `app.billing.sponsor-invoice`, target `_blank`).
  - form **New Invoice** (inline, right): date field + "New Invoice" button → POST store.
  - footer: **Add Bills to Invoice** (POST `invoices.add` with `invoice_id` + `billing_ids[]`).
- **Print view**: existing `resources/views/billing/sponsor-invoice.blade.php` (already
  standalone printable) — add patient/service grouping + `@media print` block from
  `print-invoice.html` (patient block, TOTAL, signatures).

### S7 — Fee For Service payment (`payment.html` → "Fee For Service" tab)
- **Route** `GET app.billing.sponsors.payment` (`{plan}`) → `SponsorPaymentController@create`
- **View** `resources/views/billing/sponsors/partials/fee-for-service-payment.blade.php`
  (modal fragment; tab header "Patient's Payment" reuses existing `billing/payment.blade.php`
  via S5, "Fee For Service" is this one).
- **Fields**:
  | name | control |
  |---|---|
  | `plan_id` | hidden / display |
  | `cashpoint_id` | select "Cash Point" (reuse `CashPoint` model) |
  | `payment_method_id` | select (reuse payment methods) |
  | `is_capitation` | checkbox "Payment for Capitation" |
  | `amount` | number |
  | `reference` | text |
- **Button**: *Receive Fee For Service* → POST `billing.sponsors.payment.store` →
  creates `sponsor_payments` row (+ allocation rows when not capitation), redirects to
  receipt view `resources/views/billing/sponsors/payment-receipt.blade.php`.

### S8 — Admissions index (`admissions/index.html` → 4 tabs)
- **Route** `GET app/admissions` (existing) → `AdmissionController@index`
- **View** `resources/views/admissions/index.blade.php` (existing) — extend tabs:
  | tab | query | partial |
  |---|---|---|
  | Active Admissions | `status=active` | `partials/active.blade.php` (existing) |
  | Discharged | `status=discharged` | `partials/discharged.blade.php` (existing) |
  | Requests (Inbound) | `tab=requests` | `partials/requests.blade.php` (new, S9) |
  | Bed Status | `tab=beds` | `partials/bed-status.blade.php` (new, S12) |
- **Action column** in Active: *Open* (profile), *Print Certificate* (discharged only).

### S9 — Admission Requests (`requests.html`)
- **Partial** `resources/views/admissions/partials/requests.blade.php`
- **Columns**: Date Admitted | Patient | Ward | Bed | Requested By | `*`
- **Row actions**: *Open Instance* (→ create/show), *Assign Bed* / *Change Bed* (S11 modal).
- Data: admissions with `status='requested'` or `bed_id IS NULL` (phase E adds
  `expected_discharge_at`, so also list confirmed-but-unbilled rows).

### S10 — Bed Status (`beds.status.html`)
- **Partial** `resources/views/admissions/partials/bed-status.blade.php`
- **Layout**: one card per Ward (`Ward::with(['beds'=>fn($q)=>$q->with('currentAdmission.patient.user')])`),
  card body = grid of bed tiles `col-6 col-md-3`.
- **Tile**: bed name, badge `Free` (green) / `Occupied` (red) + patient name + admitted date;
  Free tile → *Assign* button (S11); Occupied tile → link to admission profile.
- **Filter**: ward select + "Available only" switch (client-side JS hides occupied).

### S11 — Assign Bed modal (`assign-bed.html`)
- **Route** `GET app/admissions.assign-bed.form` → `@assignBedForm`, `POST …assign-bed`
- **View** `resources/views/admissions/modals/assign-bed.blade.php`
- **Fields**: `ward_id` (select2 → filters `bed_id` via `GET admissions.beds?ward=` JSON),
  `bed_id` (select2 of free beds), `admitted_at` (flatpickr datetime), `reason` (textarea).
- **Validation**: bed must be free (double-booking guard, phase E) — error surfaces as
  422 JSON `{errors:{bed_id:[...]}}`, modal shows field error.
- **Also reachable** from patient profile → *Admit* (`admissions/create/{patient}`, existing).

### S12 — Admission profile (`admission-profile.html`)
- **Route** `GET app/admissions/{admission}` (existing `show`)
- **View** `resources/views/admissions/show.blade.php` (existing) — restructure into:
  - **Header card** (existing banner) + badge (Critical/Active/Discharged) + kebab:
    *Set Critical*, *Discharge* (POST `admissions.discharge`, SweetAlert confirm),
    *Print Discharge Certificate* (blocked when balance>0 → 409 → toast),
    *Admission History* (modal → S14).
  - **Tabs** (mirror cynox 13):
    | tab | implementation |
    |---|---|
    | Labour Management | placeholder / `@can('read-antenatal')` link |
    | Progress Notes | existing `<livewire:admissions.progress-reports>` |
    | Nursing Notes | existing `<livewire:admissions.nursing-notes>` |
    | Nursing Tasks | existing `<livewire:admissions.nursing-tasks>` |
    | Fluid Chart | new partial `partials/fluid-chart.blade.php` + route S15 |
    | Vital Signs | existing `<livewire:patient-vitals>` |
    | Allergies | existing patient allergies partial |
    | Diagnoses | existing diagnoses partial |
    | Lab Requests | existing lab list partial (filtered by admission date range) |
    | Drug Prescriptions | existing drug requests partial |
    | Imaging | existing radiology requests partial |
    | Procedures | existing procedure orders partial |
    | Bills | `@include('insurance.partials.bills-table', ['mode'=>'admission','admission'=>$admission])` |
- Add `admission_id` column to `billing` (phase E) so the Bills tab filters reliably;
  backfill by `created_at BETWEEN admitted_at AND discharged_at`.
- Per-tab header actions (cynox): each tab has *Add* button opening the relevant
  `#global-modal` form (`new-nurse-note.html` → Livewire `addNote`, `new-task.html` →
  `addTask`, `new-progress-note.html` → 5-step stepper kept as one modal with sections).

### S13 — Discharge (`cause_of_death.html`)
- **View** `resources/views/admissions/modals/discharge.blade.php`
- **Fields**: `discharged_at` (flatpickr, default now), `outcome` (select:
  Recovered / Referred / Absconded / Died / LAMA), `cause_of_death` (textarea, required when
  Died), `discharged_by` (auto = auth user), `settlement` radio *Bill as discharged patient* /
  *Waive outstanding* (+ `settlement_waiver_reason` textarea, requires `@role('admin')`).
- On success: stop bed-charge scheduler for the admission, close bed, notify.

### S14 — Admission History (`admission-history.html`)
- **Route** `GET app.admissions.history` (modal) → `@history`
- **View** `resources/views/admissions/partials/history.blade.php`
- **Table**: Admitted | Discharged | Ward/Bed | Consultant | Outcome | Days | Outstanding.

### S15 — Fluid Chart (`fluid-chart.html`)
- **Partial** `resources/views/admissions/partials/fluid-chart.blade.php`
- **Table**: Time | Route (Oral/IV/Other) | Intake ml | Output ml | Urine | Vomit | Drain | Notes | *
- Intake/Output totals row; *Add* opens modal `admissions/modals/fluid-entry.blade.php`
  with `fluid_route` select sourced from config (`config('admissions.fluid_routes')`).

### S16 — Discharge Certificate (`discharge-certificate.html`)
- **Route** `GET app.admissions.certificate` (standalone print doc, `_blank`)
- **View** `resources/views/admissions/certificate.blade.php` (`@extends` none; print CSS)
- **Sections**: hospital header, patient block, admission/discharge dates, ward/bed, ward,
  diagnosis, outcome, consultant, **Financial Summary** — `CLEARED` green badge when
  `outpatientBills` outstanding = 0, else `OUTSTANDING — ₦x` red badge, signature block.

---

## 3. Blade file tree to create

```
resources/views/
  insurance/
    bills.blade.php                 S1
    reviews.blade.php               S2
    debtors.blade.php               S4
    partials/
      tabs.blade.php                tab strip Insurance | Awaiting Review | Debtors | Invoices
      bills-table.blade.php         S1/S2/S12 shared table
      patient-bills.blade.php       S5
      compact-filters.blade.php     S5 filter row
    modals/
      authorize.blade.php           S3 (authorize + transfer in one form, two buttons)
  billing/
    sponsors.blade.php              (existing — add "Invoices" action column)
    sponsor-invoice.blade.php       (existing — add print block)
    sponsors/partials/
      plan-invoices.blade.php       S6
      fee-for-service-payment.blade.php  S7
    sponsors/payment-receipt.blade.php   S7 receipt
  admissions/
    index.blade.php                 (extend tabs)
    show.blade.php                  (restructure tabs)
    certificate.blade.php           S16
    partials/
      active.blade.php              (existing)
      discharged.blade.php          (existing)
      requests.blade.php            S9
      bed-status.blade.php          S10
      fluid-chart.blade.php         S15
      history.blade.php             S14
    modals/
      assign-bed.blade.php          S11
      discharge.blade.php           S13
      fluid-entry.blade.php         S15
```

## 4. Controllers to create / extend

| file | new methods |
|---|---|
| `app/Http/Controllers/InsuranceBillingController.php` (new) | index, awaitingReview, debtors, billsFragment, bulk, authorizeForm, authorize, transferForm, transfer, cancel, editAmount |
| `app/Http/Controllers/SponsorPaymentController.php` (new) | create, store, receipt |
| `app/Http/Controllers/SponsorBillingController.php` (extend) | invoices, storeInvoice, addBills, removeBill, issue |
| `app/Http/Controllers/AdmissionController.php` (extend) | requests, beds (JSON+view), assignBedForm, assignBed, history, certificate, discharge (wire S13), setCritical, billsTab, fluidChart, storeFluidEntry |
| `app/Services/Billing/TransferService.php` (new, phase C) | transfer(Billing, plan, amount, authNo, reviewed), authorize(Billing, authNo) |

## 5. Livewire to add (stateful tabs)

| component | view | methods |
|---|---|---|
| `app/Livewire/Admissions/FluidChart.php` | `livewire/admissions/fluid-chart.blade.php` | addEntry, deleteEntry, totals |
| `app/Livewire/Insurance/BillSelection.php` (optional) | — | toggleAll, selectedIds, bulkAction — only if we want SPA-style select-all without page reload |

Existing Livewire tabs (`NursingNotes`, `NursingTasks`, `ProgressReports`, `PatientVitals`)
are reused unchanged.

## 6. Build order (aligned with phase A–F)

| step | phase | screens/files | verify |
|---|---|---|---|
| 1 | A | migrations: `is_approved`, `authorization_number`, `is_transferred`, `transferred_at`, `written_off_amount` on `billing`; `admission_id` on `billing`; `sponsor_payments`, `sponsor_payment_allocations`; admission extras; `admission_transfers` | `php artisan migrate` |
| 2 | A | global-modal loader: `data-size`, `data-modal-form` POST + notify handling in `layouts/app.blade.php` | manual |
| 3 | B | `insurance/partials/bills-table.blade.php`, `tabs`, `compact-filters`; S1 `bills.blade.php` + `InsuranceBillingController@index/billsFragment` | page 200 with seeded bills |
| 4 | B | S5 `patient-bills.blade.php`; embed in patient profile billing tab + admission Bills tab (stub) | filter switches data |
| 5 | C | S3 modal + `TransferService`; S2 reviews; bulk actions | transfer writes split, review hides from S1 |
| 6 | D | S4 debtors; S6 plan-invoices modal; S7 fee-for-service payment + receipt; extend sponsor invoice print | invoice add/remove changes totals |
| 7 | E | S9 requests, S10 bed-status, S11 assign-bed (+double-booking guard), S12 profile tabs restructure, S13 discharge modal, S14 history | assign occupied bed → 422 |
| 8 | E | bed-charge scheduler: per-day, ward×plan tariff, nursing fee line (`nursing` price option); idempotent via `BED-CHARGE-{id}-{Ymd}` + `NURSING-{id}-{Ymd}` | rerun command → no dupes |
| 9 | F | S15 fluid chart, S16 certificate, sidebar entries, permission gates, polish (empty states, badges) | certificate blocked at balance>0 |
| 10 | F | Feature tests: transfer, review filter, invoice add, assign-bed guard, certificate gate, fee-for-service allocation | `php artisan test --filter=Insurance` |

## 7. Sidebar changes (`layouts/partials/sidebar.blade.php`)

Under **Billing** (existing `@can('read-billing')`):
- Billing (existing) — exclude `app/insurance/*`
- Insurance Bills → `app.insurance.bills`
- Insurance Debtors → `app.insurance.debtors`
- Sponsor Statements (existing)
Under **Admissions** (`@if($settings->show_admission) @can('read-admission')`):
- Admissions (existing) — already covers tabs
No new top-level items.

## 8. Open decisions carried from the engine plan

1. Fee-for-service capitation: does a capitation receipt reduce plan debtors? (S4 math depends on it)
2. Review-later bills: do they block discharge certificate? (assumed **yes**, same as unpaid)
3. Waive-on-discharge: admin-only — confirm role name.
4. Transfer: does the new payer become `plan_id` on the bill (yes in cynox) — confirm we
   keep original plan on the line for reporting, or overwrite.
5. Admission consultant: required at admit or optional field on profile?
