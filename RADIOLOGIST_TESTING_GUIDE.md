# Radiologist System Testing Guide

## Quick Setup

Run this single command to create all test data:

```bash
php artisan radiologist:setup-test
```

Or use the seeder directly:

```bash
php artisan db:seed --class=RadiologistTestSeeder
```

## What Gets Created

### 4 Radiologists:
1. **Dr. Sarah Johnson** (sarah.johnson@hospital.com)
   - Rate: ₦5,000 per report
   - License: RAD-2024-001
   - Specialization: Diagnostic Radiology

2. **Dr. Michael Chen** (michael.chen@hospital.com)
   - Rate: ₦6,000 per report
   - License: RAD-2024-002
   - Specialization: Interventional Radiology

3. **Dr. Amina Okafor** (amina.okafor@hospital.com)
   - Rate: ₦5,500 per report
   - License: RAD-2024-003
   - Specialization: Neuroradiology

4. **Dr. James Williams** (james.williams@hospital.com)
   - Rate: ₦7,000 per report
   - License: RAD-2024-004
   - Specialization: Musculoskeletal Radiology

**All passwords:** `password`

### 10 Sample Radiology Requests:
- All marked as PAID (ready for findings)
- Each has a Study Instance UID
- Various priorities (Routine, Urgent, Emergency)
- Different clinical notes

## Testing Workflow

### 1. View Radiologists
- Navigate to **Radiologists** menu
- See all 4 radiologists with ₦0.00 balance
- Click on any radiologist to view details

### 2. Add Findings to Requests
- Go to **Radiology Requests** page
- You'll see 10 pending requests
- For each request:
  1. Click the dropdown → **Record Result / Findings**
  2. Select a radiologist from the dropdown
  3. Add findings in the text editor
  4. Click **Confirm & Save Findings**

### 3. Distribute Reports Among Radiologists
Suggested distribution to test different scenarios:
- Dr. Sarah Johnson: 3 reports (₦15,000 total)
- Dr. Michael Chen: 3 reports (₦18,000 total)
- Dr. Amina Okafor: 2 reports (₦11,000 total)
- Dr. James Williams: 2 reports (₦14,000 total)

### 4. Check Earnings
- Go to **Radiologists** page
- See updated "Total Reports" and "Wallet Balance" (still ₦0)
- Click **View Details** on any radiologist
- See "Pending Earnings" amount
- View earnings history table

### 5. Process Payments
On radiologist detail page:
1. Check boxes next to pending earnings
2. Click **Pay Selected Earnings**
3. Confirm payment in SweetAlert dialog
4. See wallet balance update
5. Earnings status changes from "Pending" to "Paid"

Or use **Pay All Pending** button to pay everything at once.

### 6. View Reports
- Go to **Reports** → **Radiologists Report**
- See performance metrics:
  - Total radiologists
  - Total reports completed
  - Total earnings
  - Pending vs paid amounts
- View charts:
  - Reports over time
  - Earnings by status
- See performance table with each radiologist's stats

## Manual Testing Scenarios

### Scenario 1: Single Payment
1. Complete 1 report for Dr. Sarah
2. Go to her profile
3. Pay the single earning
4. Verify wallet balance = ₦5,000

### Scenario 2: Batch Payment
1. Complete 3 reports for Dr. Michael
2. Go to his profile
3. Select all 3 earnings
4. Pay in one batch
5. Verify wallet balance = ₦18,000

### Scenario 3: Partial Payment
1. Complete 4 reports for Dr. Amina
2. Go to her profile
3. Select only 2 earnings
4. Pay selected
5. Verify 2 paid, 2 still pending
6. Verify wallet balance = ₦11,000

### Scenario 4: Report Analytics
1. Complete reports across all 4 radiologists
2. Go to Radiologists Report
3. Filter by date range
4. Verify charts update
5. Check performance table accuracy

## Verification Checklist

- [ ] All 4 radiologists created with correct rates
- [ ] All 10 radiology requests created and paid
- [ ] Can select radiologist when adding findings
- [ ] Earnings automatically created when findings saved
- [ ] Earnings show as "Pending" initially
- [ ] Can select multiple earnings for payment
- [ ] Payment confirmation dialog works
- [ ] Wallet balance updates after payment
- [ ] Earnings status changes to "Paid"
- [ ] Paid date is recorded
- [ ] Radiologist report shows correct totals
- [ ] Charts display properly
- [ ] Performance table is accurate

## Database Queries for Verification

Check radiologists:
```sql
SELECT u.firstname, u.lastname, rp.rate_per_report, rw.balance 
FROM radiologist_profiles rp
JOIN users u ON rp.user_id = u.id
LEFT JOIN radiologist_wallets rw ON rp.id = rw.radiologist_profile_id;
```

Check earnings:
```sql
SELECT rp.id, u.firstname, u.lastname, 
       COUNT(re.id) as total_reports,
       SUM(CASE WHEN re.status = 'pending' THEN re.amount ELSE 0 END) as pending,
       SUM(CASE WHEN re.status = 'paid' THEN re.amount ELSE 0 END) as paid
FROM radiologist_profiles rp
JOIN users u ON rp.user_id = u.id
LEFT JOIN radiologist_earnings re ON rp.id = re.radiologist_profile_id
GROUP BY rp.id, u.firstname, u.lastname;
```

## Cleanup

To remove test data:
```sql
-- Delete in this order to respect foreign keys
DELETE FROM radiologist_earnings;
DELETE FROM radiologist_wallets;
DELETE FROM radiology_results WHERE radiologist_profile_id IS NOT NULL;
DELETE FROM radiologist_profiles WHERE license_number LIKE 'RAD-2024-%';
DELETE FROM users WHERE email LIKE '%@hospital.com';
```

## Troubleshooting

**Issue:** No radiology tests available
- **Solution:** Create radiology tests in Settings → Radiology first

**Issue:** Requests not showing "Record Findings" option
- **Solution:** Ensure Study Instance UID is set (should be auto-set by seeder)

**Issue:** Payment not working
- **Solution:** Check that earnings status is "pending" and belongs to the radiologist

**Issue:** Wallet not updating
- **Solution:** Check RadiologistEarning::markAsPaid() method is being called

## Next Steps After Testing

1. Assign appropriate permissions/roles to radiologists
2. Configure email notifications for payment confirmations
3. Add export functionality for earnings reports
4. Implement withdrawal/payout system if needed
5. Add audit trail for payment transactions
