# Requirements Document

## Introduction

This feature adds a "Revenue Report" tab to the existing Billing Report section of the application. The tab provides a comprehensive view of all revenue generated across the system, with the ability to filter results by cash point, payment method, and branch. The application is a Laravel/PHP application with Livewire components and uses a multi-branch hospital management model.

## Glossary

- **Revenue_Report**: The new tab within the Billing Report section that displays aggregated revenue data from all payments.
- **Billing_Report**: The existing report page at `/reports/billing` that contains financial analytics.
- **Payment**: A record in the `payments` table representing a financial transaction, linked to a billing record.
- **Billing**: A record in the `billings` table representing a charge issued to a patient, scoped to a branch.
- **Cash_Point**: A physical or logical collection point for payments, identified by `cashpoint_id` on the Payment model.
- **Payment_Method**: The method used to make a payment (e.g., cash, card, transfer), identified by `payment_method_id` on the Payment model.
- **Branch**: A hospital branch, identified by `branch_id` on the Billing model.
- **ReportController**: The Laravel controller at `app/Http/Controllers/ReportController.php` that handles all report views.
- **Super_Admin**: A user with the `super-admin` role who can view data across all branches.
- **Branch_User**: A user without the `super-admin` role who is scoped to their assigned branch.

---

## Requirements

### Requirement 1: Revenue Report Tab Navigation

**User Story:** As a user, I want a "Revenue Report" tab inside the Billing Report page, so that I can access revenue analytics without leaving the billing section.

#### Acceptance Criteria

1. THE Billing_Report page SHALL display a tab navigation containing at least two tabs: the existing billing overview tab and a new "Revenue Report" tab.
2. WHEN a user clicks the "Revenue Report" tab, THE Billing_Report page SHALL display the revenue report content without a full page reload.
3. WHEN a user navigates directly to the billing report URL, THE Billing_Report page SHALL display the first (existing) tab as the default active tab.

---

### Requirement 2: Revenue Report Data Display

**User Story:** As a user, I want to see all generated revenue in the Revenue Report tab, so that I can understand the total financial performance of the facility.

#### Acceptance Criteria

1. THE Revenue_Report SHALL display a summary card showing the total revenue collected (sum of `paying_amount` from the `payments` table) for the selected date range.
2. THE Revenue_Report SHALL display a breakdown of revenue grouped by service type (derived from the linked `billings.service` column).
3. THE Revenue_Report SHALL display a breakdown of revenue grouped by payment method, showing the method name, transaction count, and total amount.
4. THE Revenue_Report SHALL display a breakdown of revenue grouped by cash point, showing the cash point name, transaction count, and total amount.
5. THE Revenue_Report SHALL display a daily revenue chart showing total payments per day for the selected date range.
6. WHEN no payment records exist for the selected filters and date range, THE Revenue_Report SHALL display an empty state message indicating no revenue data is available.

---

### Requirement 3: Date Range Filter

**User Story:** As a user, I want to filter the revenue report by a date range, so that I can analyse revenue for specific periods.

#### Acceptance Criteria

1. THE Revenue_Report SHALL provide a start date and end date input that defaults to the first and last day of the current month.
2. WHEN a user submits the date filter form, THE Revenue_Report SHALL reload and display only revenue data where `payments.created_at` falls within the selected date range (inclusive).
3. IF the start date is after the end date, THEN THE Revenue_Report SHALL display a validation error message and retain the previously valid date range.

---

### Requirement 4: Cash Point Filter

**User Story:** As a user, I want to filter the revenue report by cash point, so that I can see how much revenue was collected at each collection point.

#### Acceptance Criteria

1. THE Revenue_Report SHALL provide a dropdown filter listing all available cash points from the `cash_points` table, plus an "All Cash Points" option.
2. WHEN a user selects a specific cash point and submits the filter, THE Revenue_Report SHALL display only payment records where `payments.cashpoint_id` matches the selected cash point.
3. WHEN "All Cash Points" is selected, THE Revenue_Report SHALL display payment records from all cash points.

---

### Requirement 5: Payment Method Filter

**User Story:** As a user, I want to filter the revenue report by payment method, so that I can analyse revenue by how payments were made.

#### Acceptance Criteria

1. THE Revenue_Report SHALL provide a dropdown filter listing all available payment methods from the `payment_methods` table, plus an "All Payment Methods" option.
2. WHEN a user selects a specific payment method and submits the filter, THE Revenue_Report SHALL display only payment records where `payments.payment_method_id` matches the selected payment method.
3. WHEN "All Payment Methods" is selected, THE Revenue_Report SHALL display payment records for all payment methods.

---

### Requirement 6: Branch Filter

**User Story:** As a Super_Admin, I want to filter the revenue report by branch, so that I can compare revenue performance across different hospital branches.

#### Acceptance Criteria

1. WHERE the authenticated user has the `super-admin` role, THE Revenue_Report SHALL display a branch dropdown filter listing all active branches plus an "All Branches" option.
2. WHERE the authenticated user does not have the `super-admin` role, THE Revenue_Report SHALL NOT display the branch filter and SHALL automatically scope revenue data to the user's assigned branch.
3. WHEN a Super_Admin selects a specific branch and submits the filter, THE Revenue_Report SHALL display only revenue data linked to billings where `billings.branch_id` matches the selected branch.
4. WHEN "All Branches" is selected by a Super_Admin, THE Revenue_Report SHALL display revenue data across all branches.

---

### Requirement 7: Revenue Report Route

**User Story:** As a developer, I want a dedicated route for the revenue report, so that the report is accessible and bookmarkable.

#### Acceptance Criteria

1. THE ReportController SHALL expose a `revenue` method that handles GET requests at `/reports/revenue` and is registered under the `app.reports.revenue` named route.
2. WHEN the `revenue` route is accessed, THE ReportController SHALL apply all active query filters (date range, cash point, payment method, branch) from the request parameters before returning data to the view.
3. THE Revenue_Report view SHALL preserve all active filter values in the filter form inputs when the page is rendered after a filter submission.
