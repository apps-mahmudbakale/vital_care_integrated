# HMO / Insurance Plan Billing — Implementation Plan

Port of the `cynox_health` (Django) billing-plan & HMO design into this Laravel EMR.

Status: **plan for review** — no code written yet.

---

## 1. How cynox_health does it (the model we are copying)

### 1.1 One payer dimension: `Plan`

Everything is a plan. Cash / self-pay, HMO schemes and corporate groups are all rows in `main.Plan`;
`is_insurance` tells them apart. The cash plan is simply "the first plan with `is_insurance=False`".
There is no separate "InsuranceProvider" concept in billing code — `HMOCompany` is just a registry
that plans point at.

```
HMOCompany ──< Plan >── Branch (M2M, which branches may use the plan)
                 ^
                 │ payer FK on every ledger row
Patient ──< Insurance (patient_plan): plan, id_no (member no), expiration,
                                     primary, dependent, principal_id (free text)
```

- A patient has up to 3 `Insurance` rows; exactly one `primary` (enforced in the view, not the DB).
- Enrollment fee (`Plan.enrollment_amount`) is charged to the plan when a patient is first enrolled.

### 1.2 One tariff table: `ServiceItemCost` = (ServiceItem × Plan)

- One row per (plan, service) pair — **unique**. Price depends only on which row exists.
- `co_pay` (0–100) is the **percentage the patient pays**. `100` = full self-pay.
- `primary` = "this plan covers the service". No `primary=True` row → **service not covered** → cash price.
- Price components: main, follow_up, theatre, anaesthesia, surgeon, other (nursing fee).
- Cash plan rows are forced to `co_pay=100, primary=True`.
- Maintenance UI: per-line inline edit, batch co-pay %, batch price increment %, copy tariff between
  plans, add missing services, Excel export/import.

### 1.3 The ledger: `Bill` (signed rows), not invoices

`Bill` is a **signed transaction line** with a `payer` FK to `Plan`:

| `bill_type` | sign | meaning |
|---|---|---|
| `credit`, `insurance-credit`, `refund` | + | charge |
| `debit`, `insurance-debit` | − | payment |
| `reversal`, `discount` | − | adjustment |

Status is not an enum; "partially paid" = sum of linked payment rows (`lines_paid_for` M2M) < charge.

### 1.4 Co-pay is applied at charge time by splitting the charge in two

Inside `Bill.save()`:

```
payer = patient.primary_plan   if unexpired, else cash plan
cost  = ServiceItemCost(item, payer, primary=True)
if cost:
    gross   = is_nursing ? cost.other : (is_follow_up ? cost.follow_up : cost.price)
    sponsor = gross - gross*co_pay/100          → Bill(payer=plan,  amount_type=main)
    patient = gross * co_pay/100                → Bill(payer=cash,  same narration)  (only if > 0)
else:                                            # not covered
    patient = cash tariff price                 → Bill(payer=cash, 100 %)
```

Procedure components (theatre / anaesthesia / surgeon) are split the same way when non-zero.
Ordinary callers never pass a payer — it is derived on save.

### 1.5 Payment-required gate

```python
def has_been_paid_for(service):
    if setting.billing_type == 'post':  return True
    patient_bills = service bills where bill_type='credit', payer not insurance, amount > 0
    if patient_bills: return patient_bills.where(paid=True).exists()
    return True        # free service, or fully covered by insurance
```

So **fully insured services are auto-"paid"** and only the patient-pay portion must be settled.
Gates are applied at: visit charting, lab specimen receipt, radiology findings, pharmacy fill,
queue attend. `post` mode uses a per-patient credit limit instead.

### 1.6 Documents vs ledger

- `Invoice` + `InvoiceLine` (`unique(invoice, bill)`) = printable document grouping existing bills.
  Invoice scoped to a **patient** or a **plan** (sponsor invoice). No status field.
- `ProformaInvoice` = quotation, priced on the fly.

### 1.7 Authorisation & sponsor settlement

- No claim module. Authorisation = per-bill `auth_code` + `is_approved` + a "transfer credit to payer"
  action (re-post a cash charge to a plan, flag "review later").
- `Plan.balance` = sum of all insurance-payer rows = net amount the HMO owes.
- Insurance Debtors report = plans with positive balance. Capitation is just a boolean on a payment.

### 1.8 Deliberate gaps (do **not** port, but note)

No benefit limit, exclusions, waiting period, claim batches/remittance, aging report, plan-level
coverage %, or invoice statuses.

---

## 2. What already exists here (starting point)

Good news: **the data model is already 80 % there** — it is just never used for money.

| Concept | cynox | exists here | state |
|---|---|---|---|
| Insurer | `HMOCompany` | `hmo_groups` (`HmoGroup`) | ✅ used by patient form |
| Plan (payer) | `Plan` | `hmo_plans` (`HmoPlan`, `is_insurance`, `enrollment_amount`, `max_no`) | ✅ used, but no `is_default`, no `code`, no expiry policy |
| Patient plan membership | `Insurance` | `patients.hmo_id`, `patients.hmo_plan_id`, `dependent`, `principal_id` | ⚠ single plan on patient, **no member no / no validity dates / no primary flag** |
| Service catalog | `ServiceItem` (GFK) | `service_items` (morph `serviceable_type/id`, `category` enum) | ✅ auto-created by `LabTest`, `RadiologyTest`, `Drug`, `Procedure`, `Consumable`, `Specialty`, `Bed`, `Dialysis` — not by antenatal/vaccination/dental/ophthalmology |
| Tariff | `ServiceItemCost` | `service_item_costs` (`price, follow_up, theatre, anaesthesia, surgeon, other, co_pay, capitated`) | ✅ unique `(plan_id, service_item_id)`, maintenance UI at `config/plan-services` + Excel import/export — but **nothing applies it** |
| Legacy tariff | — | `hmo_service_prices` + `HasHmoPricing::getPriceForPatient()` | ⚠ second price store, only used to *pick* a price (no co-pay) |
| Ledger | `Bill` | `billings` (`service` string `"lab:FBC"`, `service_id`, `user_id`, `payer_id`=*patient id*, `quantity`, **integer** `amount`, boolean `status`) + `payments` | ⚠ single amount, boolean paid, no plan attribution, no co-pay, no partial payment |
| Invoice | `Invoice` | none (receipt / invoice views render a `bill_ref`) | ❌ |
| Gate | `has_been_paid_for` | 4 duplicated `isPaid()` methods with hard-coded `LIKE` | ⚠ |

Known landmines to fix along the way:

1. `billings.amount` is **integer** — co-pay math needs decimals.
2. `billings.payer_id` is inconsistently the patient id or `Auth::id()`.
3. `ServiceRequestHandler` `detectServiceType()` references `App\Models\Speciality` (class is `Specialty`)
   and charges by name lookup, so duplicate service names across categories mis-charge.
4. `ServiceItemCost::lookup()` falls back to the self-pay price **silently** — in an insurance call that
   must mean "not covered", not "charge the cash price and call it an HMO price".
5. `Patient::activePlan()` returns the self-pay plan when `hmo_plan_id` is null — fine, but it ignores validity dates.

---

## 3. Target design for this app

Keep cynox semantics, but expressed in Laravel idioms and without the legacy quirks. Two rules:

> **Rule 1 — `billings` stays the single charge ledger.** Add payer attribution and a covered/payable split.
> We do **not** introduce a second ledger.
>
> **Rule 2 — everything money-related resolves through one service class**, `BillingService`, so the
> co-pay logic exists exactly once.

### 3.1 Entity changes

```
hmo_groups (insurers)                      ← unchanged
hmo_plans (payer plans / tariff books)     ← add code, is_default, coverage fields (later phase)
patients                                   ← add member_no, plan_valid_from/to (or a patient_plans table in phase 5)
service_items                              ← unchanged
service_item_costs (tariff per plan)       ← unchanged columns; make co_pay mean "patient %"; stop writing hmo_service_prices
billings (charges)                         ← add plan_id, gross_amount, covered_amount, payable_amount,
                                             co_pay_snapshot, status enum, is_insurance_bill, auth_code, is_approved
payments (settlements)                     ← add paid_by (patient|plan), plan_id
invoices / invoice_lines                   ← new: document grouping for patient & sponsor invoices
```

### 3.2 The split model (the core idea)

One billable event = **one `billings` row**, not two. Instead of posting two ledger rows like cynox, we
store the split on the row:

| column | meaning |
|---|---|
| `plan_id` | the plan whose tariff priced this (nullable = none) |
| `gross_amount` | tariff price × qty (invoice value) |
| `covered_amount` | what the sponsor owes (gross − payable) |
| `payable_amount` | what the **patient** owes (gross × co_pay %) |
| `amount` | = `payable_amount` while unpaid → 0 once settled; kept for the existing `sum('amount')` code |
| `status` | `unpaid` / `partially_paid` / `paid` / `void` (enum; migrates `1`/`0`) |
| `is_insurance_bill` | true when `covered_amount > 0` |
| `auth_code`, `is_approved` | pre-authorisation for the sponsor portion |

Why one row rather than cynox's two: the whole app already groups by `bill_ref` and `service LIKE 'lab:%'`,
and both the payment screen and the paid-gate treat a bill_ref as one thing. A split row keeps
"is this service settled for the patient?" a single boolean (`payable_amount − paid ≤ 0`) and leaves the
sponsor receivable as `covered_amount` on the same row. Sponsor statements then group by `plan_id`.

`BillingService::priceFor($serviceable, $patient, $qty, $options)` returns a `PriceBreakdown`
(`gross, covered, payable, co_pay, plan_id`). It is the **only** place `co_pay` is read.

### 3.3 Payer resolution (same rules as cynox)

```
plan = patient's active HMO plan   if is_insurance and valid_to >= today
     = default self-pay plan        otherwise
cost = tariff(plan, service_item)  where covered
if cost exists and cost.primary/capitated-free:
     gross   = cost.component(price | follow_up | other)
     payable = round(gross * co_pay / 100, 2)
     covered = gross - payable
else:                                  # not covered by the plan
     gross = payable = self-pay tariff price
     covered = 0
```

The `primary`/coverage flag maps onto the existing `service_item_costs.capitated` column? **No** —
per the exploration, `capitated` here is a leftover. We add an explicit `is_covered` boolean and backfill
`is_covered = 1` for every row (legacy behaviour was "row exists = covered"), keeping `capitated` untouched.

### 3.4 The paid-gate (replaces the four `isPaid()` copies)

```php
Billing::isSettledFor(string $billRef, ?string $category = null): bool
// post-paid mode  → true
// no rows         → true (free or fully covered)
// otherwise       → every row has payable_amount <= sum(payments.paying_amount)
```

- Lives in `BillingService::isSettled()`.
- The four model methods (`LabRequest::isPaid`, `RadiologyRequest::isPaid`, `DrugRequest::isPaid`,
  `ConsumableRequest::isPaid`) and `ServiceRequestHandler::isBilled/content` become thin wrappers, so
  callers do not change.
- Fully covered services pass automatically — that is the main HMO behaviour patients expect.

### 3.5 Billing mode setting

Add `billing_mode` (`pre_paid` | `post_paid`) and a per-branch override in `BranchSettings`, mirroring
cynox's `Setting.billing_type`. In `post_paid`, gates defer to the patient's wallet credit limit
(`Wallet::available_credit` already exists).

---

## 4. Phased implementation

Each phase is shippable on its own; earlier phases do not change behaviour.

### Phase 0 — Preconditions & safety net (0.5 day)

- `tests/Feature/Billing/HmoBillingTest.php` skeleton: branch + user + patient + self-pay plan + lab test.
- Add factories: `PatientFactory`, `HmoPlanFactory`, `HmoGroupFactory`, `BillingFactory` (none exist).

### Phase 1 — Schema (1 day)

Migrations (dated `2026_11_17_*`):

1. `add_payer_columns_to_billings_table`
   - `amount` → `decimal(15,2)` (preserve data), `status` boolean → `string` enum (`unpaid|partially_paid|paid|void`),
     backfill `status = CASE WHEN status THEN 'paid' ELSE 'unpaid' END`.
   - `plan_id` nullable FK → `hmo_plans`, `gross_amount`, `covered_amount`, `payable_amount` decimal(15,2),
     `co_pay_snapshot` unsignedTinyInteger nullable, `is_insurance_bill` bool default false,
     `auth_code` string nullable, `is_approved` bool default true, `service_item_id` nullable FK.
   - Backfill: `gross = payable = amount`, `covered = 0`, `is_insurance_bill = false`, `co_pay_snapshot = 100`.
2. `add_paid_by_to_payments_table` — `paid_by` enum(`patient|plan`), `plan_id` nullable FK.
3. `add_insurance_details_to_patients_table` — `member_no`, `plan_valid_from`, `plan_valid_to` (nullable dates).
4. `add_is_covered_to_service_item_costs` — bool default `true`, index `(plan_id, is_covered)`.
5. `add_plan_billing_fields_to_hmo_plans` — `code` (unique nullable), `is_default` bool, `coverage_limit` decimal nullable.
6. `create_invoices_tables` — `invoices` (number, `patient_id`, `plan_id`, `issued_by`, `period_start/end`, `notes`,
   `status`), `invoice_lines` (`invoice_id`, `billing_id` unique, `amount`).
7. `update_billings_payer_id_nullable` — stop writing `Auth::id()`.

**Keep `billings.amount` as the patient-payable mirror**, so existing screens (`PaymentController`,
`BillingController::index`, receipts, wallet flows) keep working untouched in this phase.

### Phase 2 — Pricing engine (2 days)

- `app/Services/Billing/PriceBreakdown.php` (DTO).
- `app/Services/Billing/BillingService.php`:
  - `activePlanFor(Patient): HmoPlan` (validity-aware, falls back to default self-pay).
  - `priceFor(Model $serviceable, ?Patient $patient, int $qty = 1, array $opts = []): PriceBreakdown`
    — resolves `ServiceItem` by morph, looks up `ServiceItemCost` for the plan ($opts: `follow_up`, `nursing`),
    falls back to self-pay **only when the plan has no covered row**, returns the split.
  - `createCharge(...)` → inserts the `billings` row with all split columns. Single choke point.
  - `isSettled(string $billRef, ?string $category = null): bool`.
  - `settle(Billing $billing, array $paymentAttrs)` → creates `payments` row(s), recomputes `status`
    (`partially_paid` when paid < payable), sets `amount = max(0, payable − paid)`.
- `ServiceItemCost`: add `coveredFor(HmoPlan|int $plan, ServiceItem $item): ?self` returning **null** when not
  covered (separate from `lookup()` which keeps the lenient fallback for display).
- Unit tests for: full cover (co_pay 0), partial (co_pay 30), not covered, no patient plan, expired plan,
  follow-up price, nursing `other` component.

### Phase 3 — Wire the charge paths (2 days)

Replace every `Billing::create([...])` with `BillingService::createCharge()`:

| Call site | change |
|---|---|
| `ServiceRequestHandler::handleServiceRequest()` | delegate; fix `Speciality`→`Specialty`, resolve service by `(category, name, serviceable_type)` not name alone; accept an optional explicit `$serviceable` |
| `Appointments\AppointmentList::checkIn()` | pass `follow_up` flag → uses `follow_up` tariff component |
| `DrugRequestController::dispense()` | pass `Drug` model + qty; drop the `getPriceForPatient` call |
| `ConsumableRequestController::dispense()` | pass `Consumable` model |
| `AdmissionController::chargeBedFeeForDate()` + `ChargeDailyBedFees` | pass `Bed`; `nursing` component optional |
| `Patients\AntenatalProfile` | keep package logic; route through engine with `force_zero` for covered items |
| **New**: `ProcedureOrderController::store()` | create the charge (today procedures are never billed) |

Then replace the four `isPaid()` bodies with `app(BillingService::class)->isSettled($this->bill_ref, $cat)`.

Add `HasHmoPricing` → replace its body with `BillingService::priceFor(...)->payable` so the pharmacy
banner, `fill-modal` and `DrugRequestController` all agree; **delete `hmo_service_prices` reads**
(keep the table + a one-off migration that copies rows into `service_item_costs` where missing).

### Phase 4 — Checkout UI (2 days)

- `BillingController::payment()` / `processPayment()`: show per-row **Gross / Covered / Payable**; allow
  partial amounts; post the patient portion via `BillingService::settle()`; a "Sponsor portion" column is
  display-only. Wallet & credit paths preserved.
- Receipt shows `Covered by <plan>` and `Paid by patient`.
- New **Sponsor statement** page (`app.billing.sponsor`): list plans with outstanding `covered_amount`,
  drill-down by period, printable — this is cynox's "Insurance Debtors" + `Invoice(plan)` combined.
- Invoice generation: "Create invoice" from a bill_ref or a plan+period → `invoices` + `invoice_lines`.

### Phase 5 — Patient enrolment & plan admin (2 days)

- Patient create/edit already has provider → plan selects: add **member no**, **valid from/to**, and
  **dependent → principal** link (searchable patient). Enforce "one active HMO plan per patient" in
  `PatientController` validation (cynox enforces only in views; we do it in the request).
- New patient with an insurance plan → optional **enrollment charge** to the plan (`plan.enrollment_amount`),
  posted as a `billings` row with `payer_plan_id`, `payable = 0`, `covered = enrollment_amount`.
- `config/plan-services` page: add columns **Covered** (bool) and rename `Co-Pay %` help text to
  "Patient pays %"; batch co-pay and price-increment already exist (`PlanServiceController::bulkIncrement`).
- Ensure every catalog model creates a `ServiceItem` (add to `AppointmentType`, antenatal packages, vaccination,
  dental, ophthalmology) — otherwise they cannot be tariffed.

### Phase 6 — Backfill & rollout (1 day)

- Artisan `billing:backfill-hmo` — recompute `covered/payable` for existing `unpaid` billings using the
  patient's current plan; report-only by default, `--apply` to write.
- Seeder: mark the `Private` plan `is_default = true`.
- Run `PlanServiceController::import()` for each HMO tariff from the existing Excel format.
- Feature tests: end-to-end "HMO patient checks in → consultation 20 % co-pay → patient pays 20 % → charting
  allowed → lab ordered fully covered → specimen receipt allowed without payment".

### Phase 7 (optional, later) — closes cynox gaps

`Claim` batching per plan/period, remittance posting, aging report (0–30/31–60/61–90/90+),
plan benefit limits & exclusions, waiting periods, per-service pre-auth workflow.

---

## 5. Migration & compatibility notes

- `ServiceRequestHandler` callers pass `$serviceName` strings only; keep that signature, add an optional
  `Model $serviceable = null` parameter and prefer it when given.
- `PaymentController::store()` (legacy) sets `status = 1`. Map to `'paid'` after the Phase 1 enum migration.
- `Patient::billings()` uses `payer_id`; change to `user_id` (the patient FK) — the column is already the
  patient id at most call sites, `Auth::id()` at one.
- Currencies stay naira, displayed with the existing formatting; `amount` decimal(15,2) matches the rest of
  the app's money columns.
- Branch scoping: `hmo_plans` / `service_item_costs` are currently global. Keep them global for now
  (cynox scopes plans by branch M2M); revisit if branches need separate tariffs.

## 6. Effort summary

| Phase | Scope | Est. |
|---|---|---|
| 0 | test scaffolding, factories | 0.5 d |
| 1 | schema + backfill | 1 d |
| 2 | pricing engine + unit tests | 2 d |
| 3 | wire charge paths + paid-gate | 2 d |
| 4 | checkout UI, sponsor statement, invoices | 2 d |
| 5 | enrolment + plan admin | 2 d |
| 6 | backfill command + rollout + e2e | 1 d |
| **Total (to parity + improvements)** | | **~10.5 d** |

Phases 1–3 alone give the headline behaviour (HMO price + co-pay at charge time + correct paid-gate).
