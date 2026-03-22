# Ophthalmology & Dental Modules

## Overview

Two new specialized medical modules have been added to Nova Venus Core: **Ophthalmology** and **Dental**. These modules provide comprehensive patient record management for eye care and dental services.

---

## Ophthalmology Module

### Features

- **Patient Records**: Complete ophthalmology examination records
- **Visual Acuity Tracking**: OD (Right Eye), OS (Left Eye), OU (Both Eyes)
- **Refraction Data**: Prescription information for each eye
- **Intraocular Pressure (IOP)**: Pressure measurements for glaucoma monitoring
- **Slit Lamp Findings**: Anterior segment examination notes
- **Fundus Examination**: Posterior segment findings
- **Procedures**: Track procedures performed (LASIK, cataract surgery, etc.)
- **Prescriptions**: Eye drop and medication prescriptions with frequency and duration
- **Follow-up Management**: Schedule and track follow-up visits

### Database Tables

- `ophthalmology_procedures` - Available procedures
- `ophthalmology_records` - Patient examination records
- `ophthalmology_procedures_performed` - Procedures performed during visits
- `ophthalmology_prescriptions` - Medications prescribed

### Models

- `OphthalmologyRecord` - Main patient record (BranchAware, SoftDeletes)
- `OphthalmologyProcedure` - Procedure definitions
- `OphthalmologyProcedurePerformed` - Procedure tracking
- `OphthalmologyPrescription` - Prescription management

### Routes

```
GET    /app/ophthalmology              - List all records
GET    /app/ophthalmology/create       - Create new record
POST   /app/ophthalmology              - Store new record
GET    /app/ophthalmology/{id}         - View record
GET    /app/ophthalmology/{id}/edit    - Edit record
PUT    /app/ophthalmology/{id}         - Update record
DELETE /app/ophthalmology/{id}         - Delete record
```

### Key Fields

**Ophthalmology Record:**
- Chief Complaint
- Visual Acuity (OD, OS, OU)
- Refraction (OD, OS)
- Intraocular Pressure (OD, OS)
- Slit Lamp Findings
- Fundus Examination
- Diagnosis
- Treatment Plan
- Medications
- Follow-up Date & Notes

---

## Dental Module

### Features

- **Patient Records**: Complete dental examination records
- **Intraoral Examination**: Teeth and gum assessment
- **Extraoral Examination**: Face and jaw assessment
- **Periodontal Status**: Gum health tracking
- **Occlusion**: Bite assessment
- **Tooth-by-Tooth Findings**: Detailed notes per tooth (FDI notation: 11-48)
- **Procedures**: Track procedures performed (fillings, extractions, root canals, etc.)
- **Prescriptions**: Antibiotics and pain management medications
- **Radiographs**: Track X-rays taken
- **Follow-up Management**: Schedule and track follow-up visits

### Database Tables

- `dental_procedures` - Available procedures
- `dental_records` - Patient examination records
- `dental_procedures_performed` - Procedures performed during visits
- `dental_prescriptions` - Medications prescribed

### Models

- `DentalRecord` - Main patient record (BranchAware, SoftDeletes)
- `DentalProcedure` - Procedure definitions
- `DentalProcedurePerformed` - Procedure tracking with tooth number
- `DentalPrescription` - Prescription management

### Routes

```
GET    /app/dental              - List all records
GET    /app/dental/create       - Create new record
POST   /app/dental              - Store new record
GET    /app/dental/{id}         - View record
GET    /app/dental/{id}/edit    - Edit record
PUT    /app/dental/{id}         - Update record
DELETE /app/dental/{id}         - Delete record
```

### Key Fields

**Dental Record:**
- Chief Complaint
- Intraoral Examination
- Extraoral Examination
- Periodontal Status
- Occlusion
- Tooth Findings (JSON - tooth-by-tooth notes)
- Diagnosis
- Treatment Plan
- Radiographs
- Medications
- Follow-up Date & Notes

---

## Integration Features

### Branch Awareness
Both modules use the `BranchAware` trait, ensuring:
- Records are automatically scoped to the active branch
- Multi-branch deployments maintain data isolation
- Branch-specific record management

### Soft Deletes
Both modules support soft deletes for data recovery:
- Records can be restored if accidentally deleted
- Historical data is preserved

### Patient Linkage
Records are linked to patients, allowing:
- Complete patient history across all modules
- Cross-module patient data access
- Integrated patient care tracking

### User Tracking
All records track:
- Creating user (doctor/dentist)
- Creation timestamp
- Update history

---

## Usage Examples

### Creating an Ophthalmology Record

```php
$record = OphthalmologyRecord::create([
    'patient_id' => $patient->id,
    'branch_id' => session('active_branch_id'),
    'user_id' => auth()->id(),
    'visit_date' => now(),
    'chief_complaint' => 'Blurred vision',
    'va_od' => '6/6',
    'va_os' => '6/9',
    'iop_od' => 14.5,
    'iop_os' => 15.2,
    'diagnosis' => 'Myopia',
    'treatment_plan' => 'Prescribe glasses',
]);
```

### Creating a Dental Record

```php
$record = DentalRecord::create([
    'patient_id' => $patient->id,
    'branch_id' => session('active_branch_id'),
    'user_id' => auth()->id(),
    'visit_date' => now(),
    'chief_complaint' => 'Tooth pain',
    'diagnosis' => 'Dental caries on tooth 16',
    'treatment_plan' => 'Filling required',
    'tooth_findings' => [
        '16' => 'Caries on occlusal surface',
        '26' => 'Healthy',
    ],
]);
```

---

## Future Enhancements

Potential additions:
- Ophthalmology: Visual field testing, OCT imaging integration
- Dental: Panoramic X-ray integration, 3D imaging
- Both: Billing integration for procedures
- Both: Appointment scheduling
- Both: Patient education materials
- Both: Treatment outcome tracking

---

## Database Migration

Run migrations to create the tables:

```bash
php artisan migrate
```

This will create all necessary tables for both modules.

---

## Notes

- Both modules are branch-aware and support multi-branch deployments
- Records are automatically assigned to the active branch
- Soft deletes allow for data recovery
- All records track the creating user and timestamps
- Procedures and prescriptions can be added during record creation or later
