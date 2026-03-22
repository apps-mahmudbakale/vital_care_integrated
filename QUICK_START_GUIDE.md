# Nova Venus Core - Quick Start Guide

## System Overview

Nova Venus Core is a comprehensive hospital management system with multi-branch support, featuring:
- Patient management across multiple branches
- Ophthalmology and Dental modules
- Branch-level inventory tracking
- Service availability management per branch
- Cross-branch patient access with branch-scoped services

---

## Key Components

### 1. Branch Management
- **Model**: `App\Models\Branch`
- **Controller**: `App\Http\Controllers\BranchController`
- **Features**: Multi-branch support, branch-specific settings, user assignment

### 2. Ophthalmology Module
- **Models**: 
  - `OphthalmologyRecord` - Patient visit records
  - `OphthalmologyProcedure` - Available procedures
  - `OphthalmologyProcedurePerformed` - Procedures performed
  - `OphthalmologyPrescription` - Medications prescribed
- **Controller**: `App\Http\Controllers\OphthalmologyController`
- **Routes**: `/ophthalmology/*`

### 3. Dental Module
- **Models**:
  - `DentalRecord` - Patient visit records
  - `DentalProcedure` - Available procedures
  - `DentalProcedurePerformed` - Procedures performed
  - `DentalPrescription` - Medications prescribed
- **Controller**: `App\Http\Controllers\DentalController`
- **Routes**: `/dental/*`

### 4. Service Availability Management
- **Model**: `App\Models\BranchServiceAvailability`
- **Service**: `App\Services\BranchServiceManager`
- **Features**: Control service availability per branch, branch-specific pricing

### 5. Inventory Tracking
- **Models**: `DrugBatch`, `ConsumableBatch`, `PharmacyStore`
- **Features**: Branch-level stock tracking, expiry date management

---

## Common Tasks

### Create an Ophthalmology Record
```php
$record = OphthalmologyRecord::create([
    'patient_id' => $patientId,
    'branch_id' => $branchId,
    'user_id' => auth()->id(),
    'visit_date' => now()->date(),
    'chief_complaint' => 'Blurred vision',
    'va_od' => '6/6',
    'va_os' => '6/9',
    'diagnosis' => 'Myopia',
]);
```

### Create a Dental Record
```php
$record = DentalRecord::create([
    'patient_id' => $patientId,
    'branch_id' => $branchId,
    'user_id' => auth()->id(),
    'visit_date' => now()->date(),
    'chief_complaint' => 'Tooth pain',
    'diagnosis' => 'Dental caries',
    'tooth_findings' => ['16' => 'Caries', '26' => 'Healthy'],
]);
```

### Check Service Availability
```php
use App\Services\BranchServiceManager;

// Check if a drug is available in a branch
$available = BranchServiceManager::isServiceAvailable(
    $branchId, 
    'drug', 
    $drugId
);

// Get available drugs in a branch
$drugs = BranchServiceManager::getAvailableServices($branchId, 'drug');

// Get branch-specific price
$price = BranchServiceManager::getServicePrice($branchId, 'drug', $drugId);
```

### Check Drug Stock
```php
use App\Services\BranchServiceManager;

// Get available stock batches
$batches = BranchServiceManager::getAvailableDrugStock($branchId, $drugId);

// Get total quantity
$quantity = BranchServiceManager::getDrugStockQuantity($branchId, $drugId);
```

### Enable/Disable Services
```php
use App\Services\BranchServiceManager;

// Enable a service for a branch
BranchServiceManager::enableService($branchId, 'drug', $drugId, $price = null);

// Disable a service
BranchServiceManager::disableService($branchId, 'drug', $drugId);

// Set branch-specific price
BranchServiceManager::setServicePrice($branchId, 'drug', $drugId, 5000);
```

---

## Database Queries

### Get All Ophthalmology Records for a Patient
```php
$records = OphthalmologyRecord::where('patient_id', $patientId)
    ->with(['proceduresPerformed.procedure', 'prescriptions'])
    ->latest()
    ->get();
```

### Get All Dental Records for a Branch
```php
$records = DentalRecord::where('branch_id', $branchId)
    ->with(['patient', 'user'])
    ->latest()
    ->paginate(20);
```

### Get Services Available in a Branch
```php
$services = BranchServiceAvailability::where('branch_id', $branchId)
    ->where('is_available', true)
    ->get();
```

### Get Drug Stock by Branch
```php
$stock = DrugBatch::where('branch_id', $branchId)
    ->where('drug_id', $drugId)
    ->where('quantity', '>', 0)
    ->where('expiry_date', '>', now())
    ->sum('quantity');
```

---

## API Endpoints

### Ophthalmology
- `GET /ophthalmology` - List all records
- `POST /ophthalmology` - Create new record
- `GET /ophthalmology/{id}` - View record
- `PUT /ophthalmology/{id}` - Update record
- `DELETE /ophthalmology/{id}` - Delete record
- `GET /ophthalmology/patient/{patient}` - Create for patient

### Dental
- `GET /dental` - List all records
- `POST /dental` - Create new record
- `GET /dental/{id}` - View record
- `PUT /dental/{id}` - Update record
- `DELETE /dental/{id}` - Delete record
- `GET /dental/patient/{patient}` - Create for patient

---

## Important Notes

### BranchAware Trait
Models using `BranchAware` trait are automatically scoped to the active branch:
- `OphthalmologyRecord`
- `DentalRecord`

To bypass branch scoping:
```php
OphthalmologyRecord::withoutGlobalScope(BranchScope::class)->get();
```

### Soft Deletes
Both `OphthalmologyRecord` and `DentalRecord` use soft deletes:
```php
// Get only non-deleted records
$records = OphthalmologyRecord::all();

// Get all records including deleted
$records = OphthalmologyRecord::withTrashed()->get();

// Get only deleted records
$records = OphthalmologyRecord::onlyTrashed()->get();

// Restore a deleted record
$record->restore();

// Permanently delete
$record->forceDelete();
```

### Tooth Numbering (Dental)
Uses FDI notation (11-48):
- 11-18: Upper right quadrant
- 21-28: Upper left quadrant
- 31-38: Lower left quadrant
- 41-48: Lower right quadrant

---

## Configuration

### Enable/Disable Modules
Modules can be enabled/disabled per branch via `BranchSettings`:
```php
$settings = BranchSettings::where('branch_id', $branchId)->first();
$settings->update([
    'ophthalmology_enabled' => true,
    'dental_enabled' => true,
]);
```

### Service Types
Supported service types in `BranchServiceAvailability`:
- `drug` - Pharmacy drugs
- `lab_test` - Laboratory tests
- `radiology_test` - Radiology tests
- `procedure` - Surgical procedures
- `consumable` - Medical consumables

---

## Troubleshooting

### Models Not Found
Ensure all models are properly imported:
```php
use App\Models\OphthalmologyRecord;
use App\Models\DentalRecord;
use App\Models\BranchServiceAvailability;
```

### Branch Scoping Issues
If records are not appearing, check:
1. Active branch is set in session: `session('active_branch_id')`
2. Records have correct `branch_id`
3. User has access to the branch

### Service Availability Not Working
Ensure:
1. Service is enabled in `BranchServiceAvailability`
2. Service exists in respective table (drugs, lab_tests, etc.)
3. Using correct `service_type` value

---

## Next Steps

1. Create views for ophthalmology and dental modules
2. Integrate with patient profile pages
3. Add sidebar navigation with feature toggles
4. Create admin interface for service availability management
5. Update request forms to filter by branch availability
6. Implement inventory deduction logic

See `IMPLEMENTATION_COMPLETE.md` for detailed next steps.
