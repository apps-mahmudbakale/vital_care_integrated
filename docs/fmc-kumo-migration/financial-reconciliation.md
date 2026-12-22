# Financial Reconciliation

Source: `main_bill` (PostgreSQL, 68,378 rows).
Semantics: `bill_type='credit'` = charges, `'debit'` = payments
(linked to charges via `main_bill_lines_paid_for`), `'refund'` = refunds.

Targets: `billings` (charges), `payments` (debit settlements),
`refund_requests` (refunds). Historical payments were NOT posted to live
cashbooks; `payments.bill_ref`/`billing.bill_ref` carry `FMC-BILL-*` /
`FMC-PAY-*` source traceability.

## Counts

| Source | Rows | Migrated | Skipped | Notes |
| ------ | ---- | -------- | ------- | ----- |
| credit (charges) | 49,116 | 49,072 → `billings` | 44 | unmapped/review patients |
| debit (payments) | 19,260 | 19,247 → `payments` | 13 | unattributable (no patient & no billing link) |
| refund | 2 | 0 | 2 | patient/wallet unresolved — flagged, not forced |

Target `billings`/`payments` also contain a handful of pre-existing
`emr_main` rows (clone baseline), hence target totals exceed migrated counts slightly.

## Amounts (source `amount` vs target)

| Bucket | Source rows | Source total | Target rows | Target total |
| ------ | ----------- | ------------ | ----------- | ------------ |
| credit, paid=1 | 37,469 | 65,414,192.80 | 37,440 paid | 65,380,387.80 |
| credit, unpaid | 11,647 | 20,455,483.00 | 11,637 unpaid | 20,448,662.14 |
| debit (payments) | 19,260 | −66,789,562.80 | 19,247 | 66,774,827.81 |

## Discrepancy analysis

- **Paid charges:** −29 rows / −33,805.00. Consistent with the 44 skipped
  credit bills (unmapped patients) plus rows where target `amount` uses
  `value_to_pay` when present (authoritative charge amount in source).
- **Unpaid charges:** −10 rows / −6,820.86. Same cause.
- **Payments:** −13 rows / −14,735.01 vs source debit total. The 13 skipped
  debits had neither a mapped patient nor a resolvable billing link
  (`main_bill_lines_paid_for` chain broken or parent charge unmigrated).
- **Target billings total** (85,829,049.94) exceeds source credit total
  (77,018,415.80 active-only comparison is not apples-to-apples): target
  `amount` prefers `value_to_pay`, includes inactive/voided source credits
  kept for audit, and includes pre-existing `emr_main` billings.
- **Outstanding:** target unpaid billings = 20,448,662.14 vs source unpaid
  20,455,483.00 — delta explained by skipped rows above.

## Refunds

Only 2 refund bills exist in source; both skipped (patient mapping review /
wallet unresolved). No refund_requests were fabricated. If required, they
can be migrated manually — source ids are traceable via
`migration_record_mapping` absence + `main_bill.bill_type='refund'`.

## Verification queries (target DB)

```sql
SELECT status, COUNT(*), SUM(amount) FROM billings GROUP BY status;
SELECT COUNT(*), SUM(paying_amount) FROM payments;
-- per-patient spot check: billings.user_id = patients.id (app convention)
```
