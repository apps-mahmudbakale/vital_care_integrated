# Implementation Tasks

## Tasks

- [x] 1. Add revenue route to web.php
  - [x] 1.1 Add `Route::get('/revenue', [ReportController::class, 'revenue'])->name('revenue');` inside the `reports` prefix group in `routes/web.php`

- [x] 2. Refactor `ReportController::revenue()` with full filter support
  - [x] 2.1 Replace the existing `revenue()` stub with the full implementation: parse `start_date`, `end_date`, `cashpoint_id`, `payment_method_id`, `branch_id` from request
  - [x] 2.2 Add date validation — if `start_date > end_date`, return back with error
  - [x] 2.3 Build base query joining `payments` to `billings`; apply branch scoping (non-super-admin locked to session branch, super-admin uses optional `branch_id` filter)
  - [x] 2.4 Apply optional `cashpoint_id` and `payment_method_id` filters to base query
  - [x] 2.5 Compute aggregations: `total_revenue`, `daily_revenue`, `revenue_by_method`, `revenue_by_cashpoint`, `revenue_by_service`
  - [x] 2.6 Load dropdown data: `CashPoint::all()`, `PaymentMethod::all()`, `Branch::all()` (super-admin only)
  - [x] 2.7 Pass all data + active filter values + `is_super_admin` flag to `reports.revenue` view

- [x] 3. Add tab navigation to billing report view
  - [x] 3.1 Add Bootstrap tab nav to `resources/views/reports/billing.blade.php` with "Billing Overview" (active) and "Revenue Report" tabs

- [x] 4. Create `resources/views/reports/revenue.blade.php`
  - [x] 4.1 Extend `layouts.app`, add page header with back button and tab nav (Revenue Report tab active)
  - [x] 4.2 Add filter form (GET): start date, end date, cash point dropdown, payment method dropdown, branch dropdown (super-admin only), Filter button
  - [x] 4.3 Display validation error alert when date range is invalid
  - [x] 4.4 Add total revenue summary card
  - [x] 4.5 Add daily revenue bar chart using Chart.js
  - [x] 4.6 Add revenue by payment method section: doughnut chart + table (method / count / total)
  - [x] 4.7 Add revenue by cash point table (cash point / count / total)
  - [x] 4.8 Add revenue by service table (service / count / total)
  - [x] 4.9 Show empty state message when `total_revenue == 0` and no data exists
