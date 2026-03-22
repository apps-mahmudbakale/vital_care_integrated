# Design Document: Standalone RIS

## Overview

The Standalone RIS (Radiology Information System) is a self-contained module that enables radiology departments to receive, process, and report imaging studies for any subject — including walk-ins and external referrals — without requiring EMR patient registration. It is toggled per branch via a `ris_mode_enabled` flag on `BranchSettings`.

The module reuses the existing `RadiologyTest`, `RadiologyCategory`, `RadiologistProfile`, `RadiologistEarning`, and Orthanc/DICOM viewer infrastructure. It introduces two new first-class models — `RisOrder` and `RisReport` — and a Livewire worklist component.

---

## Architecture

```mermaid
graph TD
    A[Branch Settings<br/>ris_mode_enabled] -->|gate check| B[RIS Routes<br/>/app/ris/]
    B --> C[RisOrderController]
    B --> D[RisReportController]
    B --> E[Livewire: RisWorklist]

    C --> F[RisOrder Model]
    D --> G[RisReport Model]

    F -->|BranchAware| H[branch_id scoping]
    F -->|optional| I[Patient linkage]
    G --> J[RadiologistEarning]
    G --> K[RadiologistProfile]

    F --> L[RadiologyTest → RadiologyCategory]
    F --> M[Orthanc StudyInstanceUID]
    M --> N[Weasis / OHIF Viewer]
```

The module sits entirely under the existing `auth` + `ensure-active-branch` middleware stack, with an additional `ris.enabled` middleware gate. All data is branch-scoped via the `BranchAware` trait.

---

## Components and Interfaces

### Middleware: `EnsureRisEnabled`

**Path:** `app/Http/Middleware/EnsureRisEnabled.php`

Checks that the active branch has `ris_mode_enabled = true` on its `BranchSettings`. Returns 403 if not.

```php
// Registered in bootstrap/app.php as alias 'ris.enabled'
public function handle(Request $request, Closure $next): Response
{
    $branchId = session('active_branch_id');
    $settings = BranchSettings::where('branch_id', $branchId)->first();
    if (!$settings?->ris_mode_enabled) {
        abort(403, 'Standalone RIS is not enabled for this branch.');
    }
    return $next($request);
}
```

### RisOrderController

**Path:** `app/Http/Controllers/RisOrderController.php`

| Method | Route | Description |
|---|---|---|
| `index` | GET /app/ris/orders | Renders worklist view (hosts Livewire component) |
| `create` | GET /app/ris/orders/create | Order creation form |
| `store` | POST /app/ris/orders | Validates and persists new RisOrder |
| `show` | GET /app/ris/orders/{risOrder} | Order detail / status view |
| `edit` | GET /app/ris/orders/{risOrder}/edit | Edit order (pre-report) |
| `update` | PUT /app/ris/orders/{risOrder} | Update order fields |
| `assign` | POST /app/ris/orders/{risOrder}/assign | Assign radiologist |
| `linkPatient` | POST /app/ris/orders/{risOrder}/link-patient | Link registered Patient |
| `addStudyUid` | GET /app/ris/orders/{risOrder}/add-study-uid | Study UID form (modal) |
| `storeStudyUid` | POST /app/ris/orders/{risOrder}/store-study-uid | Persist StudyInstanceUID |
| `viewer` | GET /app/ris/orders/{risOrder}/viewer | DICOM viewer redirect |

### RisReportController

**Path:** `app/Http/Controllers/RisReportController.php`

| Method | Route | Description |
|---|---|---|
| `create` | GET /app/ris/orders/{risOrder}/report | Findings form |
| `store` | POST /app/ris/orders/{risOrder}/report | Submit findings, create RisReport + earning |
| `edit` | GET /app/ris/reports/{risReport}/edit | Edit unapproved report |
| `update` | PUT /app/ris/reports/{risReport} | Update unapproved report |
| `approve` | POST /app/ris/reports/{risReport}/approve | Approve report |
| `print` | GET /app/ris/reports/{risReport}/print | Print approved report |

### Livewire: `RisWorklist`

**Path:** `app/Livewire/Ris/RisWorklist.php`

Reactive worklist with live filtering. Public properties:

```php
public string $search = '';
public string $status = '';        // Pending|Assigned|Reported|Completed
public string $categoryId = '';    // RadiologyCategory id
public string $priority = '';      // Routine|Urgent|STAT
public string $dateFrom = '';
public string $dateTo = '';
public int $perPage = 20;
```

Calls `resetPage()` on any filter change via `updating()` hook. Renders `livewire.ris.worklist`.

---

## Data Models

### Migration: add `ris_mode_enabled` to `branch_settings`

```php
Schema::table('branch_settings', function (Blueprint $table) {
    $table->boolean('ris_mode_enabled')->default(false)->after('auto_checkin');
});
```

`BranchSettings::$fillable` and `$casts` updated accordingly.

### Migration: `ris_orders`

```php
Schema::create('ris_orders', function (Blueprint $table) {
    $table->id();
    $table->string('order_ref', 12)->unique();
    $table->foreignId('branch_id')->constrained();
    $table->foreignId('radiology_test_id')->constrained();
    $table->foreignId('radiologist_profile_id')->nullable()->constrained();
    $table->foreignId('patient_id')->nullable()->constrained(); // set on linkage
    $table->foreignId('created_by')->constrained('users');

    // Subject demographics (always preserved)
    $table->string('subject_name');
    $table->date('subject_dob')->nullable();
    $table->string('subject_sex', 10)->nullable();
    $table->string('subject_phone', 20)->nullable();

    // Order details
    $table->enum('priority', ['Routine', 'Urgent', 'STAT'])->default('Routine');
    $table->enum('status', ['Pending', 'Assigned', 'Reported', 'Completed'])->default('Pending');
    $table->string('referring_clinician')->nullable();
    $table->string('referring_facility')->nullable();
    $table->text('clinical_indication')->nullable();
    $table->string('study_instance_uid')->nullable()->unique();

    $table->timestamps();
    $table->softDeletes();
});
```

### Migration: `ris_reports`

```php
Schema::create('ris_reports', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ris_order_id')->constrained()->cascadeOnDelete();
    $table->foreignId('radiologist_profile_id')->constrained();
    $table->foreignId('patient_id')->nullable()->constrained(); // mirrors order linkage
    $table->foreignId('submitted_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');

    $table->longText('findings');
    $table->boolean('is_approved')->default(false);
    $table->timestamp('approved_at')->nullable();

    $table->timestamps();
    $table->softDeletes();
});
```

### Model: `RisOrder`

**Path:** `app/Models/RisOrder.php`

```php
class RisOrder extends Model
{
    use BranchAware, SoftDeletes;

    protected $fillable = [
        'order_ref', 'branch_id', 'radiology_test_id', 'radiologist_profile_id',
        'patient_id', 'created_by',
        'subject_name', 'subject_dob', 'subject_sex', 'subject_phone',
        'priority', 'status', 'referring_clinician', 'referring_facility',
        'clinical_indication', 'study_instance_uid',
    ];

    protected $casts = ['subject_dob' => 'date'];

    // Relationships
    public function test(): BelongsTo          // → RadiologyTest
    public function radiologistProfile(): BelongsTo  // → RadiologistProfile
    public function patient(): BelongsTo       // → Patient (nullable)
    public function createdBy(): BelongsTo     // → User
    public function report(): HasOne           // → RisReport

    // Helpers
    public static function generateOrderRef(): string  // 'RIS-' . strtoupper(str()->random(8))
    public function hasStudyUid(): bool
    public function isAssigned(): bool
    public function isReported(): bool
    public function isCompleted(): bool
}
```

`order_ref` is auto-generated in a `creating` boot hook.

### Model: `RisReport`

**Path:** `app/Models/RisReport.php`

```php
class RisReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ris_order_id', 'radiologist_profile_id', 'patient_id',
        'submitted_by', 'approved_by',
        'findings', 'is_approved', 'approved_at',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function order(): BelongsTo              // → RisOrder
    public function radiologistProfile(): BelongsTo // → RadiologistProfile
    public function patient(): BelongsTo            // → Patient (nullable)
    public function submittedBy(): BelongsTo        // → User
    public function approvedBy(): BelongsTo         // → User (nullable)
    public function earning(): HasOne               // → RadiologistEarning (via ris_report_id)
}
```

### RadiologistEarning — extension

`RadiologistEarning` gains a nullable `ris_report_id` foreign key column (migration adds it). The existing `radiology_result_id` remains for backward compatibility. The `earning()` relationship on `RisReport` uses `ris_report_id`.

```php
// Migration addition
$table->foreignId('ris_report_id')->nullable()->constrained('ris_reports')->nullOnDelete();
```

### Patient linkage to existing radiology history (Requirement 8.3)

When `patient_id` is set on a `RisOrder`, the standard `RadiologyRequests` worklist query is extended with a union/scope that also returns `RisOrder` records for that patient. A simpler approach: the patient's radiology history view queries both `radiology_requests` and `ris_orders` where `patient_id` matches, presenting them in a unified list.

---

## Routes Structure

```php
// routes/web.php — inside the auth + ensure-active-branch group
Route::prefix('ris')->name('ris.')->middleware('ris.enabled')->group(function () {
    Route::get('orders', [RisOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [RisOrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [RisOrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{risOrder}', [RisOrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{risOrder}/edit', [RisOrderController::class, 'edit'])->name('orders.edit');
    Route::put('orders/{risOrder}', [RisOrderController::class, 'update'])->name('orders.update');
    Route::post('orders/{risOrder}/assign', [RisOrderController::class, 'assign'])->name('orders.assign');
    Route::post('orders/{risOrder}/link-patient', [RisOrderController::class, 'linkPatient'])->name('orders.link-patient');
    Route::get('orders/{risOrder}/add-study-uid', [RisOrderController::class, 'addStudyUid'])->name('orders.add-study-uid');
    Route::post('orders/{risOrder}/store-study-uid', [RisOrderController::class, 'storeStudyUid'])->name('orders.store-study-uid');
    Route::get('orders/{risOrder}/viewer', [RisOrderController::class, 'viewer'])->name('orders.viewer');

    Route::get('orders/{risOrder}/report', [RisReportController::class, 'create'])->name('reports.create');
    Route::post('orders/{risOrder}/report', [RisReportController::class, 'store'])->name('reports.store');
    Route::get('reports/{risReport}/edit', [RisReportController::class, 'edit'])->name('reports.edit');
    Route::put('reports/{risReport}', [RisReportController::class, 'update'])->name('reports.update');
    Route::post('reports/{risReport}/approve', [RisReportController::class, 'approve'])->name('reports.approve');
    Route::get('reports/{risReport}/print', [RisReportController::class, 'print'])->name('reports.print');
});
```

---

## Views Structure

```
resources/views/
└── ris/
    ├── orders/
    │   ├── index.blade.php       (hosts <livewire:ris.worklist />)
    │   ├── create.blade.php
    │   ├── show.blade.php
    │   ├── edit.blade.php
    │   ├── add-study-uid-modal.blade.php
    │   └── assign-modal.blade.php
    └── reports/
        ├── create.blade.php      (findings form)
        ├── edit.blade.php
        └── print.blade.php       (print layout)

resources/views/livewire/ris/
└── worklist.blade.php
```

Navigation: a `@if($branchSettings->ris_mode_enabled)` guard in the sidebar renders a "RIS" nav item with icon `ti tabler-radioactive` linking to `route('app.ris.orders.index')`.

---

## Access Control

Spatie permission gates are checked inline via `$this->authorize()` or `abort_if()`:

| Action | Required role/permission |
|---|---|
| Create RIS_Order | `radiology-receptionist`, `radiologist`, or `admin` |
| Assign radiologist | `radiology-supervisor` or `admin` |
| Submit findings | active `RadiologistProfile` or `admin` |
| Approve report | `radiology-supervisor` or `admin` |
| Link patient | `radiology-supervisor`, `receptionist`, or `admin` |
| Re-link patient | `radiology-supervisor` or `admin` (explicit check) |
| Print report | any authenticated user (report must be approved) |

---

## Earnings Integration

`RisReportController::store()` mirrors the logic in `RadiologyRequestController::addFindings()`:

```php
$test = $risOrder->test;
$categoryId = $test->radiology_category_id;
$ratePerReport = $radiologist->getRateForCategory($categoryId);

if (!$ratePerReport) {
    return back()->withErrors(['findings' => 'No rate configured for this imaging category.']);
}

RadiologistEarning::create([
    'radiologist_profile_id' => $radiologist->id,
    'ris_report_id'          => $report->id,
    'amount'                 => $ratePerReport,
    'status'                 => 'pending',
]);
```

The existing `RadiologistController` and earnings payout flow work unchanged because `RadiologistEarning` records are queried by `radiologist_profile_id`, regardless of whether they originated from a `RadiologyResult` or a `RisReport`.

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: RIS route access matches ris_mode_enabled

*For any* branch, a request to any RIS route should succeed (2xx) when `ris_mode_enabled` is `true` and be denied (403) when `ris_mode_enabled` is `false`.

**Validates: Requirements 1.2, 1.3**

---

### Property 2: Walk-in order creation without patient

*For any* valid combination of subject demographics (name, dob, sex, phone), creating a `RisOrder` without a `patient_id` should succeed and persist all provided demographic fields unchanged.

**Validates: Requirements 2.1**

---

### Property 3: order_ref uniqueness

*For any* collection of `RisOrder` records, all `order_ref` values must be distinct.

**Validates: Requirements 2.2**

---

### Property 4: Priority constraint

*For any* `RisOrder`, the `priority` field must be one of `Routine`, `Urgent`, or `STAT`; any other value must be rejected at validation.

**Validates: Requirements 2.4**

---

### Property 5: New orders start as Pending

*For any* newly created `RisOrder`, the `status` field must equal `Pending`.

**Validates: Requirements 2.7**

---

### Property 6: Radiologist assignment updates status

*For any* `RisOrder` in `Pending` status and any active `RadiologistProfile`, assigning the radiologist should set `radiologist_profile_id` on the order and transition `status` to `Assigned`.

**Validates: Requirements 4.1, 4.2**

---

### Property 7: Findings blocked without assigned radiologist

*For any* `RisOrder` with no `radiologist_profile_id`, attempting to submit findings must be rejected.

**Validates: Requirements 4.3**

---

### Property 8: StudyInstanceUID uniqueness

*For any* two distinct `RisOrder` records, they cannot share the same non-null `study_instance_uid`.

**Validates: Requirements 5.3**

---

### Property 9: Report creation on findings submission

*For any* `RisOrder` with an assigned radiologist and non-empty findings, submitting findings must create exactly one `RisReport` linked to that order and transition the order `status` to `Reported`.

**Validates: Requirements 6.1, 6.3**

---

### Property 10: Empty findings rejected

*For any* string composed entirely of whitespace (or the empty string), submitting it as findings must be rejected and no `RisReport` created.

**Validates: Requirements 6.2**

---

### Property 11: Earning created on report submission

*For any* findings submission that succeeds, a `RadiologistEarning` record must be created with `amount` equal to the radiologist's category-specific rate and `status = pending`.

**Validates: Requirements 6.4**

---

### Property 12: Approval records approver, timestamp, and completes order

*For any* `RisReport` approval, `approved_by` must be set to the approving user's id, `approved_at` must be a non-null timestamp, and the associated `RisOrder` status must transition to `Completed`.

**Validates: Requirements 7.1, 7.2**

---

### Property 13: Print output contains required fields

*For any* approved `RisReport`, the rendered print view must contain the subject's name, study modality/test name, findings text, radiologist's name, approval timestamp, and branch name.

**Validates: Requirements 7.4**

---

### Property 14: Patient linkage stores patient_id and preserves demographics

*For any* `RisOrder` without a linked patient, linking a registered `Patient` must set `patient_id` on both the `RisOrder` and its associated `RisReport` (if one exists), while leaving `subject_name`, `subject_dob`, `subject_sex`, and `subject_phone` unchanged.

**Validates: Requirements 8.1, 8.2, 8.4**

---

### Property 15: Linked order appears in patient radiology history

*For any* `RisOrder` linked to a `Patient`, querying that patient's radiology history must include the linked order.

**Validates: Requirements 8.3**

---

### Property 16: Worklist filter correctness

*For any* combination of status, category, priority, date range, or search term filters applied to the worklist, every returned `RisOrder` must satisfy all active filter criteria, and no matching order must be omitted.

**Validates: Requirements 9.1, 9.2, 9.3**

---

### Property 17: Branch isolation invariant

*For any* `RisOrder` created while a branch is active, its `branch_id` must equal the session's `active_branch_id`, and the worklist must never return orders from a different branch.

**Validates: Requirements 10.1, 10.2**

---

### Property 18: RBAC enforcement

*For any* action restricted by role (order creation, assignment, findings submission, approval, patient linkage), a user without the required role must receive a 403 response.

**Validates: Requirements 11.1, 11.2, 11.3, 11.4, 11.5**

---

## Error Handling

| Scenario | Handling |
|---|---|
| `ris_mode_enabled = false` | `EnsureRisEnabled` middleware → `abort(403)` |
| No radiologist rate for category | `store()` returns `back()->withErrors(...)` with descriptive message |
| Findings submitted without assigned radiologist | Controller gate check → 403 |
| Print attempted on unapproved report | Controller check → `back()->with('error', ...)` |
| Re-linkage without supervisor role | `abort_unless(...)` → 403 |
| Duplicate `study_instance_uid` | DB unique constraint + validation rule → validation error |
| Duplicate `order_ref` | Retry loop in `generateOrderRef()` until unique |

---

## Testing Strategy

### Unit / Feature Tests

Focus on specific examples, integration points, and error conditions:

- `RisOrder` model: `generateOrderRef()` produces unique values, `status` transitions, demographic preservation after patient linkage.
- `EnsureRisEnabled` middleware: returns 403 when flag is false, passes through when true.
- `RisReportController::store()`: rejects empty findings, rejects missing radiologist, rejects missing category rate, creates earning on success.
- `RisReportController::approve()`: sets `approved_by`, `approved_at`, transitions order to Completed.
- `RisReportController::print()`: returns 403 for unapproved report.
- RBAC: each restricted action returns 403 for unauthorized roles.

### Property-Based Tests

Use **Pest** with the **[pest-plugin-faker](https://github.com/pestphp/pest-plugin-faker)** or **[LazyFox / fast-check port](https://github.com/dubture/php-quickcheck)** — specifically **[PHPUnit-QuickCheck](https://github.com/steos/php-quickcheck)** or the simpler approach of Pest's `dataset` with randomized inputs. For a Laravel project the recommended library is **[Pest + `$this->faker`](https://pestphp.com)** with explicit iteration loops (minimum 100 runs per property).

Each property test must be tagged with a comment in the format:
`// Feature: standalone-ris, Property {N}: {property_text}`

**Property test outline:**

```php
// Feature: standalone-ris, Property 3: order_ref uniqueness
it('generates unique order_refs across many orders', function () {
    $refs = collect(range(1, 100))->map(fn() => RisOrder::generateOrderRef());
    expect($refs->unique()->count())->toBe(100);
});

// Feature: standalone-ris, Property 5: new orders start as Pending
it('always sets status to Pending on creation', function () {
    foreach (range(1, 100) as $_) {
        $order = RisOrder::factory()->create();
        expect($order->status)->toBe('Pending');
    }
});

// Feature: standalone-ris, Property 10: empty findings rejected
it('rejects whitespace-only findings for any whitespace string', function () {
    $whitespaceInputs = [' ', '   ', "\t", "\n", "  \t  \n  "];
    foreach ($whitespaceInputs as $input) {
        $response = $this->actingAs($radiologist)->post(route('app.ris.reports.store', $order), [
            'findings' => $input,
        ]);
        $response->assertSessionHasErrors('findings');
    }
});

// Feature: standalone-ris, Property 16: worklist filter correctness
it('returns only orders matching active filters', function () {
    foreach (range(1, 100) as $_) {
        $status = fake()->randomElement(['Pending', 'Assigned', 'Reported', 'Completed']);
        RisOrder::factory()->count(10)->create(['status' => $status]);
        $results = (new RisWorklist)->getFilteredQuery(['status' => $status])->get();
        expect($results->every(fn($o) => $o->status === $status))->toBeTrue();
    }
});
```

Minimum 100 iterations per property test. Each property-based test must reference its design document property number in the tag comment.
