# Insurance Billers & Admissions — Port Plan from `cynox_health`

Companion to `hmo-billing-plan.md` (the pricing engine, already implemented).
This document covers two remaining areas studied in `cynox_health` and how to bring
them into this Laravel app **without** adopting cynox's weaknesses.

Status: **plan for review** — no code written yet.

---

## Part 1 — What cynox actually does

### 1.1 Insurance billers

| Concept | cynox model | Shape |
|---|---|---|
| Company / biller | `main.HMOCompany` | `name, phone, email, address` — **a registry only**. No code, no credit terms, no account, no `is_active`. |
| Group | `main.Group` | `name` — used only for the enrollee report. |
| Plan (the payer) | `main.Plan` | `name, hmo→HMOCompany, tags, group, branches(M2M), enrollment_amount, signup_amount, phone, email, is_insurance, maximum_beneficiaries, logo`. `is_default` = oldest non-insurance plan. |
| Tariff | `main.ServiceItemCost` | `(plan, item) unique`, `price, follow_up, theatre, anaesthesia, surgeon, other, co_pay% , primary`. |
| Membership | `main.Insurance` | `patient, plan, id_no, expiration, dependent, principal_id, primary, active`. `Patient.plan_primary` / `plan_secondary`. |

Billing-time resolution (`main/models.py:1349-1396`, inside `Bill.save()`):

```python
if self.patient.plan_primary is not None and self.patient.plan_primary.expiration >= today:
    self.payer = self.patient.plan_primary.plan
else:
    self.payer = Plan.objects.filter(is_insurance=False).order_by('id').first()

service_cost = ServiceItemCost.objects.filter(Q(item=self.service, plan=self.payer, primary=True)).first()
if service_cost:                          # covered → sponsor line + patient co-pay line
    self.unit_price = price - price * co_pay/100
    second_part.unit_price = price * co_pay/100; second_part.payer = <private plan>
else:                                     # not in tariff → payer rewritten to private, full price
    self.payer = <private plan>; self.unit_price = private_price
```

The **claim/"biller" workflow** is three manually-driven pieces — there is no
`CompanyBill`, `Claim` or receivable model (`Bill.is_claimed` / `is_validated`
exist but are never written):

1. **Transfer & authorization** — `billing/views.py:354-390` (`transfer-bill`):
   an *existing* patient charge is re-pointed at a sponsor plan
   (`bill.payer = plan; amount = POST amount; auth_code = ...; is_approved = not review; is_transferred = True; save(no_recompute=True)`).
   The "difference" (what the hospital writes off) is computed in the form and
   **thrown away**. Bills with `is_approved=False` land in a separate
   "Bills to review" list and are cleared one-by-one.
2. **Grouping into a sponsor invoice** — `insurance_invoices`
   (`views.py:546-567`): tick any insurance bills, pick an existing `Invoice`
   for that plan or create an empty one, then one `InvoiceLine(bill, invoice)`
   per bill. No period, no status, no submission tracking.
3. **Sponsor payment** — `payment` (`views.py:80-97`): a **standalone**
   `Bill(bill_type='debit', patient=None, payer=plan)` with a free-text
   reference and an "is_capitation" flag. It is **not linked to any invoice or
   charge**; `Plan.balance` is just `Sum(Bill.amount)` so the credit "offsets"
   implicitly. No ageing, no per-invoice settlement, no allocation.

### 1.2 Admissions

| Concept | cynox model | Notes |
|---|---|---|
| Ward | `Ward` | `name, labour_ward, branches(M2M)`; price comes from its `ServiceItem` × `ServiceItemCost`. |
| Bed | `Bed` | `name, ward, free(Boolean)`, `unique(ward,name)`. `occupant` derived from active admission. |
| Admission | `Admission` | `patient, critical, ward, bed, create_date, create_uid, reason, status(active/discharged), anticipated_discharge_date, outcome(success/transfer/negative/death/dama/lama/tama), discharge_date, discharge_user, cause_of_death_1/2`. **No doctor, no payer, no admission number, no transfer history.** |
| Bed charge | Celery `main.tasks.bed_charge` @ 01:00 daily | Two bills per day per admission: `Admissions Bed Charge` (`price`) and `Nursing Service Fee` (`other`). Idempotency = `(admission, narration, is_nursing_charge, date)` existence check. |

Key behaviours:

- **No bill, deposit or package is created on admission.** `new_request`
  just saves the row; `bed` may even be empty ("Inbound / no bed" queue).
- Rate lookup is **ward × plan** (`ServiceItem(ward) × ServiceItemCost(plan)`),
  never bed × plan. Nursing fee = `other` column on the same cost row.
- Bed is assigned by setting `bed.free = False`; **no server-side
  double-booking guard** — the UI filters `free=1`. Discharge frees it.
- **Discharge has no billing step** (`views.py:535-550`): status/outcome set,
  tasks ended, bed freed. The only money gate is when *printing the discharge
  certificate*: refuse if `patient.balance > 0`. Deposits are ordinary debit
  bills applied manually to private-payer lines; insurance shares are excluded.
- Outcome `transfer` does **not** record where to; DAM A / LAMA / TAMA / death
  are just outcome values.
- In-stay lab/pharmacy/procedure charges are separate bills with an optional
  `admission` FK — there is no consolidated "admission bill".

---

## Part 2 — Gap analysis vs. this app (today)

| Area | cynox | emr now | Verdict |
|---|---|---|---|
| Company/biller registry | `HMOCompany` (thin) | `HmoGroup` (`name, phone, email, address`), plans link via `hmo_id`; UI **not routed** any more | Almost sufficient — add the few fields that make it usable as a debtor account. |
| Plan | `Plan` | `HmoPlan` (+ `code, is_default, coverage_limit`) | Fine. |
| Membership | `Insurance` (many, primary flag) | `Patient.hmo_plan_id` + `member_no` + `plan_valid_from/to` | Fine for one active plan; multi-plan = later. |
| Charge split | two rows | one row with `gross/covered/payable` | Better — keep. |
| Authorization | transfer form + review list | `auth_code`, `is_approved` columns exist, **never set** | Port + improve. |
| Sponsor invoice | ad-hoc grouping | `Invoice` + `invoice_lines`, has `period_start/end`, `status` | Port status lifecycle + payment link. |
| Sponsor payment | standalone signed bill, unlinked | `Payment.paid_by`/`plan_id` columns exist, **never used** | Need a real `sponsor_payments` ledger + allocations. |
| Receivables / ageing | none | none | Add. |
| Bed fee | nightly, ward×plan, price + `other` as nursing fee | nightly command + on-admission + on-discharge; bed×plan; **no nursing fee** | Port nursing fee; make idempotent. |
| Double-booking guard | none | **none** (`AdmissionController::store`) | Add (unique partial index + validation). |
| Ward/bed transfer | `assign_bed` releases old bed | **no transfer action** | Add with history. |
| Discharge | no billing, no checkout | back-charges days, frees bed, no settlement check | Add outcome + checkout gate (configurable) + discharge summary. |
| No-bed / inbound | `bed=NULL` + "Inbound" list | `bed_id` nullable already | Add list + UI. |
| Admission ↔ bills | optional FK on some models | bills have no `admission_id` | Add `admission_id` so the stay's bill is visible. |
| Branch scope | — | `BranchScope` global on `Billing` | **Watch out**: bed charges must pass `branch_id`. |
| Patient balance | excludes insurance share | `billings()` keyed on `payer_id`, but `createCharge` writes `user_id` → **patient balance is broken** | Fix in Phase A (blocker). |

Three defects must be fixed before porting anything:

1. `Patient::billings()` uses `payer_id`; bills are created with `user_id = patient->id`
   (`BillingService::createCharge`, `BillingService.php:174`). Fix to `user_id`.
2. `PaymentController::createPaymentAndUpdateBilling` creates a `Payment` **and**
   calls `settle()` which creates another → double-count. Make `settle()` the only writer.
3. `AdmissionController::store` charges day 1 and `destroy` loops days
   `admitted_at..today` **inclusive** even when a discharge happens the same
   day, so a same-day admission/discharge charges twice unless the ref matches
   (it does match — day-1 ref is the same `Ymd` — so it's the "already billed"
   silent skip that saves it; still race-prone).

---

## Part 3 — Target design

### 3.1 Entities

```
HmoGroup (biller / company)            ← rename in UI to "Insurance Company"
  + code (unique, nullable)
  + payment_terms_days (int, default 30)
  + contact_person, account_no, is_active
  └──< HmoPlan (payer plan)

Billing
  + admission_id  (nullable FK, setNull)  ← the inpatient stay this charge belongs to
  + transferred_at, written_off_amount    ← bill-transfer bookkeeping
  + (existing) auth_code, is_approved, plan_id, covered/payable

sponsor_payments                        ← money received from a plan
  number, plan_id, received_on, amount, method, reference,
  is_capitation, notes, received_by, branch_id, deleted_at
  └──< sponsor_payment_allocations      ← which invoice/charge it settles
        sponsor_payment_id, invoice_id (nullable), billing_id (nullable), amount

Invoice (plan invoice = claim pack)
  + submitted_at, approved_at, rejected_at, rejected_reason
  + paid_amount (derived from allocations)
  status: draft → issued → submitted → approved → paid | rejected | cancelled

Admission
  + admission_no (unique, e.g. ADM-2026-000123)
  + consultant_id (nullable FK users)
  + outcome (nullable enum: recovered|transfer|death|dama|lama|tama)
  + discharged_by (nullable FK users)
  + bed_charged_through (date, nullable)   ← high-water mark for bed-day charges
  + expected_discharge_at (date, nullable)
  + settlement_waiver_reason (text, nullable)  ← audit trail when discharged with balance

admission_transfers
  admission_id, from_ward_id, from_bed_id, to_ward_id, to_bed_id,
  transferred_at, transferred_by, reason
```

Ward keeps its own price mapping: `ServiceItem(category='bed', serviceable=Bed)` already
exists per bed (`Bed::booted()`); we charge via the **ward's** representative bed/service
so a ward move changes the rate. Simpler alternative used below: keep charging the
**bed's** service item (current behaviour) but read the nursing fee from the same
`ServiceItemCost->other` per plan. Ward-level pricing is handled in Phase D2 as an option.

### 3.2 Rules

**Insurance biller rules**

- A charge is created at the patient's active plan with the co-pay split (already done).
- If the charge must be moved to a different payer (patient was cash, now HMO
  approved), use **Bill Transfer**, which:
  - re-prices the charge against the receiving plan *iff* the plan covers the service;
    otherwise the covered amount stays 0 and the payer is recorded with
    `is_insurance_bill=false` (visible as "not covered") — never silently rewrites
    the patient's payable amount.
  - records `auth_code`, sets `is_approved` unless "review later", `transferred_at`.
  - stores `written_off_amount` when the sponsor authorizes less than the gross
    (cynox computed and discarded this).
  - **Never** changes an already-paid charge without a reversal (guard).
- `is_approved=false` charges appear in a **Review Queue**; approving sets
  `is_approved=true`. Only approved covered amounts may enter an invoice.
- Invoice covers `period_start..period_end` (default: current month) and only
  charges with `covered_amount > 0` that aren't already invoiced.
  `issued → submitted → approved → paid|rejected`. Paid is derived, not typed.
- Sponsor payments are a **separate ledger** with allocations. Rule:
  `invoice.paid_amount = Σ allocations`, and an invoice is `paid` when
  `paid_amount >= total`. Payments may also be on-account
  (`invoice_id = null`, `billing_id = null`) which is how cynox's "fee for service"
  advance appears, but here it is explicit and allocatable later.
- Capitation payments (`is_capitation = true`) never allocate to invoices; they
  reduce the plan's receivable directly.
- **Receivable** per plan = `Σ covered_amount (approved, not void, not invoiced-cancelled)`
  `− Σ allocated payments` `− capitation received`. Ageing buckets by charge date:
  0-30, 31-60, 61-90, 90+.

**Admission rules**

- One open admission per bed, one open admission per patient — enforced by a
  unique partial index (`status='admitted'`) plus `DB::transaction` + `lockForUpdate`.
- Bed fee is charged **per day actually occupied**, from `admitted_at` to the day
  before discharge (discharge day is **not** charged by default; configurable via
  `branch_settings.discharge_day_charged`). Charging is idempotent by
  `BED-CHARGE-{admission}-{Ymd}` and tracked with `bed_charged_through`.
- Two lines per day (ported from cynox): **Bed Charge** (`price`) and
  **Nursing Fee** (`other`) when `other > 0`. Both go through the same plan split,
  so an HMO patient's co-pay applies to both.
- Transfers: moving ward/bed closes the day on the old rate and opens the new
  rate from the transfer date (no pro-rata within a day; the transfer date is
  billed at the new rate).
- Discharge: charges any remaining days, writes the outcome, frees the bed,
  stores `discharged_by`, and runs **checkout**:
  - patient payable outstanding > 0 → blocked unless a user with
    `waive-discharge-balance` permission confirms with a reason (stored on
    `settlement_waiver_reason`).
  - sponsor covered outstanding is **not** a blocker (it moves to receivables).
  - prints a discharge summary listing the stay's charges (patient vs sponsor columns).

---

## Part 4 — Phases

Effort estimates assume one developer familiar with the codebase.

### Phase A — Fix foundations (0.5 day) *(prerequisite)*

- A1. `Patient::billings()` → `hasMany(Billing::class, 'user_id')`; delete `outstandingBalance()` duplication (keep `payableBalance()`).
- A2. `PaymentController::createPaymentAndUpdateBilling`: remove the double payment creation; call `BillingService::settle()` only; remove `dd()` in `store`.
- A3. Add unique index `billings(bill_ref, service)` **not** possible because one ref can produce several services — instead add `billings(bill_ref, service_id, service)` unique where service is charge type; plus `admission_id` column (migration, nullable, `cascadeOnDelete` = null).
- A4. Backfill `admission_id` for existing `BED-CHARGE-{id}-` refs.

Tests: patient balance = sum of payable of their bills; paying once records one payment row; re-running bed charge for a day is a no-op.

### Phase B — Biller registry & plan admin (1 day)

- B1. Migration `hmo_groups`: `code` (unique nullable), `payment_terms_days` (default 30), `contact_person`, `account_no`, `is_active`.
- B2. Route the existing `HmoGroupPlanManager` Livewire component at
  `app/settings/insurance` (it is currently unrouted) **or** extend
  `settings/plans.blade.php` with a "Company" select + create modal.
  Recommendation: extend the plans page (one screen, less surface area), and keep
  the old component unrouted for later removal.
- B3. Plans table: link plan → company, show company column; add a
  "Company" filter. Add the company's `payment_terms_days` used in ageing.

Tests: company CRUD, plan requires nothing, unique code.

### Phase C — Authorization, transfer & review queue (2 days)

- C1. `BillingService::transfer(Billing $bill, HmoPlan $plan, float $authorizedAmount, ?string $authCode, bool $reviewLater, float $writeOff = 0)`:
  - refuses if `$bill->payments()->exists()` and not void;
  - re-prices via `breakdownForPlan()` for the receiving plan (option `write_off` caps `payable`);
  - sets `plan_id`, `is_insurance_bill = covered > 0`, `auth_code`, `is_approved = !$reviewLater`, `transferred_at`.
- C2. `BillingService::approve(Billing $bill)` — sets `is_approved`, requires `auth_code` unless a permission bypass is given.
- C3. `BillingService::void` — refuse if paid; void unpaid payments first (none allowed) — keep simple: refuse if any payment exists.
- C4. Routes: `POST billing/{billing}/transfer`, `POST billing/{billing}/approve`,
  `POST billing/{billing}/void`. Controller: `BillingController` (+ `permission:update-billing`).
- C5. Views:
  - Transfer modal on `billing/show.blade.php` and `patients/show.blade.php` bill rows
    (only for unsettled, not-yet-transferred charges): receiving plan (patient's plan
    or any insurance plan), authorized amount (default `gross_amount`), difference
    shown live (= written off), auth code, "review later" toggle.
  - `billing/review.blade.php`: list `is_insurance_bill && !is_approved` grouped by plan,
    bulk approve.
- C6. Sidebar: "Bills to Review" with a count badge under Billing.

Tests: transfer to a covered plan produces covered>0 and is_approved per toggle;
transfer cannot change a paid bill; review list only shows unapproved; write-off
reduces the invoiceable amount.

### Phase D — Sponsor invoices, payments, statements (3 days)

- D1. Migration: invoice `submitted_at, approved_at, rejected_at, rejected_reason, paid_amount`;
  `sponsor_payments` + `sponsor_payment_allocations` (+ `branch_id`, soft deletes).
- D2. `SponsorBillingController` expanded:
  - `invoice()` — only approved lines, refuses lines already invoiced (unique already),
    sets `status='issued'`, requires `period_start/end` defaults to current month;
  - `submit($invoice)`, `approveInvoice()`, `reject($invoice, reason)`, `cancel()`;
  - `recordPayment(Request)` — amount, method, reference, capitation flag,
    optional per-invoice allocations (prefilled with invoice totals, capped at outstanding);
    creates `SponsorPayment` + allocations in a transaction, recalculates invoice `paid_amount`/status.
- D3. `SponsorPaymentController` or same controller: `index` (ledger), `store`, `destroy`
  (refuse if allocations exist unless reversed).
- D4. `receivables()` page: per plan (and per company) totals, ageing buckets,
  invoice list with statuses, payments received vs charged. "Statement" view
  printable per company × period.
- D5. Routes:
  ```
  GET  billing/sponsors                       (existing index → add receivable summary)
  GET  billing/sponsors/receivables
  POST billing/sponsors/invoice               (existing)
  GET  billing/sponsors/invoice/{invoice}     (existing)
  POST billing/sponsors/invoice/{invoice}/submit|approve|reject|cancel
  GET  billing/sponsors/payments
  POST billing/sponsors/payments
  GET  billing/sponsors/statement/{hmoGroup}  (printable, period filter)
  ```
- D6. Views: extend `billing/sponsors.blade.php` (receivable/ageing table),
  new `billing/sponsor-payments.blade.php`, `billing/sponsor-statement.blade.php`,
  invoice view gets status action buttons + payments received section.

Tests: invoice only picks approved, not-invoiced lines; payment allocations update
invoice status; capitation does not allocate; receivable = covered − allocated − capitation;
ageing buckets correct at 30/31/90 day boundaries.

### Phase E — Admission lifecycle (3 days)

- E1. Migration `admissions`: `admission_no` unique, `consultant_id`, `outcome`,
  `discharged_by`, `expected_discharge_at`, `bed_charged_through`, `settlement_waiver_reason`.
  New table `admission_transfers`. Unique partial index on `(bed_id)` where `status='admitted'`
  (MySQL 8 supports functional/partial via generated column; fall back to app-level
  `lockForUpdate` on SQLite for tests).
  Add `branch_settings`: `discharge_day_charged` (bool, default false), `charge_nursing_fee` (bool, default true).
- E2. `AdmissionService` (new, `app/Services/Admissions/AdmissionService.php`):
  - `admit(Patient, Ward, ?Bed, array $attrs)` — transaction, guards (patient has no open
    admission, bed free), sets bed `occupied`, charges day 1;
  - `transfer(Admission, Ward, Bed, ?string $reason)` — guards, releases old bed, charges
    outstanding days up to transfer date on old bed, opens new;
  - `discharge(Admission, ?string $outcome, array $opts)` — charges remaining days,
    settlement check, outcome, `discharged_by`, frees bed, ends open nursing tasks;
  - `chargeThrough(Admission, Carbon $date)` — shared idempotent day-loop used by
    store, command, transfer, discharge (replaces `chargeBedFeeForDate`).
- E3. Bed fee lines: `chargeDay()` creates up to two charges
  (`bed:{bed}` price; `nursing:{bed}` with `['nursing' => true]` when configured and `other > 0`),
  both with `admission_id` and refs `BED-CHARGE-...` / `NURS-CHARGE-...`.
- E4. Controller: replace `destroy` with `discharge` (`POST admissions/{admission}/discharge`),
  add `transfer` routes; `store` delegates to `AdmissionService::admit`;
  `destroy` removed (or repurposed to cancel an admission with zero charges + permission `delete-admission`).
- E5. Command `app:charge-daily-bed-fees`: `->dailyAt('01:00')->withoutOverlapping()`,
  iterate open admissions, set `bed_charged_through`.
- E6. Views: admission create — show ward/bed availability, warn if patient already admitted;
  show page — tabs "Charges" (query bills by `admission_id`, patient vs sponsor columns),
  "Transfers" (history), discharge modal (outcome select, expected flags, outstanding summary,
  waiver reason when balance remains), print discharge summary.
- E7. Index page: add "Inbound (no bed)" filter and outcome column.

Tests: double-admit blocked; double-bed blocked; transfer charges old rate up to transfer
day and new rate after; discharge-day not charged by default; same-day admit/discharge
charges one day; nursing fee appears only when `other > 0`; discharge blocked with
patient balance unless waiver permission; bed freed; idempotent re-run of the daily command.

### Phase F — Polish & verification (1 day)

- F1. Permissions seed: `transfer-billing`, `approve-billing`, `waive-discharge-balance`,
  `submit-sponsor-invoice`, `record-sponsor-payment`, `transfer-admission`. Add to admin.
- F2. Permissions enforced on new routes; existing `BillingController`/`AdmissionController`
  get `permission:read-billing` / `permission:read-admission` middleware.
- F3. Tests for all above; run full suite (RIS failures are pre-existing).
- F4. Manual verification with a logged-in user: transfer → review → approve →
  invoice → submit → pay → receivable ageing → admit → transfer → discharge with/without balance.
- F5. Docs: short operator note in `docs/plans/` describing the lifecycle.

**Total: ~10.5 days.** Critical path: A → C → D; E is independent after A.

---

## Part 5 — Deliberate deviations from cynox

| cynox behaviour | Why it is a problem | What we do instead |
|---|---|---|
| Two bill rows per charge (sponsor + patient) | Payment reconciliation is ambiguous; refunds hit the wrong row | Single row with `gross/covered/payable` (already shipped). |
| "Difference" on transfer is computed but discarded | Silent write-offs; no audit | `written_off_amount` persisted. |
| `is_approved` defaults True; review is optional | Charges reach sponsor unpaid-for | Default **False** for transferred charges; invoices only take approved lines. |
| Sponsor payments are unsigned standalone bills | No way to know which invoice was paid; `Plan.balance` drifts | `sponsor_payments` + explicit allocations; invoice `paid_amount` derived. |
| Bed fee only at 01:00, no pro-rata, discharge day depends on task timing | Inconsistent charges | Day-loop with high-water `bed_charged_through`; discharge-day policy explicit. |
| No double-booking guard | Two patients in one bed | Transaction + lock + unique partial index. |
| Discharge has no settlement step | Patients leave with debts | Checkout gate with waiver permission + audit reason. |
| No admission transfer record | Lost rate history | `admission_transfers` table. |
| Nursing fee is a column (`other`) with no toggle | Charged even when not provided | `charge_nursing_fee` branch setting. |

---

## Part 6 — Open questions for the business

1. Should the **discharge day** be billed? (plan assumes: no; configurable)
2. When a sponsor authorizes less than the bill (e.g. ₦10,000 of ₦12,000), is the
   ₦2,000 a write-off, or billed to the patient? (plan assumes: write-off, recorded)
3. Do sponsors pay per invoice or with a monthly advance (capitation + fee-for-service)?
   (plan supports both)
4. Is the **nursing fee** part of the bed service price or a separate line? (plan: separate line, toggle)
5. Should a patient with an expired plan still be admitted as "insurance pending"?
   (plan: no — falls back to self-pay; can be transferred later via Bill Transfer)
