# Radiologist Category-Specific Rates

## Overview
Radiologists can now have different rates for different imaging modalities/categories. This allows fine-grained control over compensation based on the complexity or type of imaging study.

## How It Works

### Default Rate
- Each radiologist still has a default `rate_per_report` that applies when no category-specific rate is set
- This serves as a fallback for any imaging category without a specific rate

### Category-Specific Rates
- Radiologists can set custom rates for specific imaging categories (X-Ray, CT Scan, MRI, Ultrasound, Mammography, etc.)
- When a radiologist records findings for a test, the system automatically uses:
  1. The category-specific rate if one exists for that imaging type
  2. The default rate if no category-specific rate is set

## Database Structure

### New Table: `radiologist_category_rates`
```
- id (primary key)
- radiologist_profile_id (foreign key)
- radiology_category_id (foreign key)
- rate_per_report (decimal)
- created_at, updated_at
- unique constraint on (radiologist_profile_id, radiology_category_id)
```

## Models

### RadiologistCategoryRate
New model representing the relationship between radiologists and category-specific rates.

### RadiologistProfile (Updated)
- New relationship: `categoryRates()` - returns all category-specific rates
- New method: `getRateForCategory($categoryId)` - returns the rate for a specific category, or the default rate if not found

## Usage

### Setting Rates
1. Go to Edit Radiologist page
2. Scroll to "Category-Specific Rates" section
3. Enter rates for specific imaging categories
4. Leave blank to use the default rate
5. Save

### Viewing Rates
- Radiologist profile shows both default rate and all category-specific rates
- Category-specific rates are displayed in a table on the profile view

### Automatic Calculation
When recording findings:
- System retrieves the imaging test's category
- Looks up the radiologist's rate for that category
- Uses category-specific rate if available, otherwise uses default rate
- Creates earning record with the appropriate amount

## Example Scenario

**Radiologist: Dr. Smith**
- Default rate: ₦5,000 per report
- X-Ray rate: ₦3,000 (simpler studies)
- CT Scan rate: ₦8,000 (more complex)
- MRI rate: ₦10,000 (most complex)

When Dr. Smith records findings:
- For an X-Ray: earns ₦3,000
- For a CT Scan: earns ₦8,000
- For an Ultrasound (no specific rate): earns ₦5,000 (default)

## Files Modified/Created

### New Files
- `database/migrations/2026_03_14_000001_create_radiologist_category_rates_table.php`
- `app/Models/RadiologistCategoryRate.php`
- `RADIOLOGIST_CATEGORY_RATES.md` (this file)

### Modified Files
- `app/Models/RadiologistProfile.php` - Added relationship and helper method
- `app/Http/Controllers/RadiologistController.php` - Updated edit/update methods
- `app/Http/Controllers/RadiologyRequestController.php` - Updated addFindings to use category-specific rates
- `resources/views/radiologists/edit.blade.php` - Added category rates form
- `resources/views/radiologists/show.blade.php` - Display category-specific rates
