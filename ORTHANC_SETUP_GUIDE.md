# Orthanc + OHIF Integration Setup Guide

This guide explains how to set up Orthanc DICOM server with OHIF viewer and automatic integration with your EMR system.

## Overview

When DICOM images are uploaded to Orthanc:
1. Orthanc receives the DICOM study
2. Lua script extracts PatientID and StudyInstanceUID
3. Script sends HTTP POST to Laravel endpoint
4. Laravel finds the patient and updates the radiology request
5. StudyInstanceUID is automatically assigned to the request

## Files Created

```
├── docker-compose.orthanc.yml          # Docker setup for Orthanc + OHIF
├── orthanc/
│   ├── orthanc.json                    # Orthanc configuration
│   └── orthanc-callback.lua            # Lua script for webhooks
├── ohif/
│   └── app-config.js                   # OHIF viewer configuration
└── app/Http/Controllers/
    └── OrthancWebhookController.php    # Laravel webhook handler
```

## Setup Steps

### 1. Configure Environment Variables

Add to your `.env` file:

```env
# Orthanc Configuration
ORTHANC_URL=http://localhost:8042
ORTHANC_USERNAME=orthanc
ORTHANC_PASSWORD=orthanc

# OHIF Viewer
OHIF_URL=http://localhost:3000

# API Token for Orthanc callbacks (generate a secure token)
ORTHANC_API_TOKEN=your-secure-token-here
```

### 2. Update Lua Script Configuration

Edit `orthanc/orthanc-callback.lua` and update:

```lua
local EMR_ENDPOINT = 'http://host.docker.internal:8000/api/orthanc/study-uploaded'
local EMR_API_TOKEN = 'your-secure-token-here'  -- Match your .env
```

**Note:** `host.docker.internal` allows Docker containers to access your host machine's localhost.

### 3. Start Orthanc and OHIF

```bash
# Start the services
docker-compose -f docker-compose.orthanc.yml up -d

# Check logs
docker-compose -f docker-compose.orthanc.yml logs -f orthanc
```

### 4. Verify Services

Check that services are running:

```bash
# Orthanc Web Interface
curl http://localhost:8042/app/explorer.html

# Orthanc API
curl http://localhost:8042/system

# OHIF Viewer
curl http://localhost:3000

# Laravel Webhook Endpoint
curl http://localhost:8000/api/orthanc/test
```

## How It Works

### 1. DICOM Upload Flow

```
DICOM Modality → Orthanc (Port 4242)
                    ↓
              Lua Script Triggered
                    ↓
         Extract PatientID & StudyUID
                    ↓
    HTTP POST to Laravel (/api/orthanc/study-uploaded)
                    ↓
         Find Patient by Hospital Number
                    ↓
    Update RadiologyRequest with StudyUID
```

### 2. Lua Script Callbacks

The script uses `OnStableStudy` callback which fires when:
- All images of a study have been received
- No new images received for 10 seconds (StableAge)

This prevents multiple notifications for the same study.

### 3. Laravel Webhook Handler

The webhook:
1. Validates incoming data
2. Finds patient by `hospital_no` (matches DICOM PatientID)
3. Finds pending radiology requests for that patient
4. Updates the most recent request with StudyInstanceUID
5. Changes status to "In Progress"

## Testing the Integration

### Test 1: Upload DICOM via Orthanc Web UI

1. Open http://localhost:8042/app/explorer.html
2. Click "Upload" button
3. Select DICOM files
4. Watch Orthanc logs for Lua script output
5. Check Laravel logs for webhook received

### Test 2: Send DICOM via DICOM Protocol

```bash
# Using dcm4che tools
storescu -c ORTHANC@localhost:4242 /path/to/dicom/files/

# Using DCMTK
dcmsend localhost 4242 /path/to/dicom/files/*.dcm
```

### Test 3: Manual Webhook Test

```bash
curl -X POST http://localhost:8000/api/orthanc/study-uploaded \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer your-secure-token-here" \
  -d '{
    "study_instance_uid": "1.2.840.113619.2.55.3.test",
    "patient_id": "HN000001",
    "study_date": "20260312",
    "study_description": "Chest X-Ray",
    "modality": "CR"
  }'
```

## Workflow Example

### Scenario: Patient needs Chest X-Ray

1. **Doctor creates radiology request in EMR**
   - Patient: John Doe (Hospital No: HN000123)
   - Test: Chest X-Ray
   - Status: Pending
   - StudyInstanceUID: NULL

2. **Radiology technician performs X-Ray**
   - Uses DICOM modality (X-Ray machine)
   - Sets PatientID = HN000123
   - Sends images to Orthanc (DICOM C-STORE)

3. **Orthanc receives images**
   - Stores DICOM files
   - Lua script extracts:
     - PatientID: HN000123
     - StudyInstanceUID: 1.2.840.113619.2.55.3.12345

4. **Lua script notifies Laravel**
   - POST to /api/orthanc/study-uploaded
   - Payload includes PatientID and StudyInstanceUID

5. **Laravel updates database**
   - Finds patient with hospital_no = HN000123
   - Finds pending radiology request
   - Updates: study_instance_uid = 1.2.840.113619.2.55.3.12345
   - Updates: status = "In Progress"

6. **Radiologist can now view images**
   - Goes to Radiology Requests
   - Clicks "Record Result / Findings"
   - OHIF viewer loads with StudyInstanceUID
   - Views images and adds report

## Troubleshooting

### Issue: Webhook not received

**Check Orthanc logs:**
```bash
docker logs emr-orthanc
```

Look for:
- "New stable study received"
- "Notifying EMR system..."
- HTTP response codes

**Check Laravel logs:**
```bash
tail -f storage/logs/laravel.log
```

### Issue: Patient not found

**Verify PatientID matches Hospital Number:**
```sql
SELECT id, hospital_no FROM patients WHERE hospital_no = 'HN000123';
```

**Check DICOM PatientID tag:**
- Open study in Orthanc web UI
- View DICOM tags
- Verify PatientID (0010,0020) matches hospital_no

### Issue: StudyUID not updating

**Check radiology request status:**
```sql
SELECT id, patient_id, status, study_instance_uid 
FROM radiology_requests 
WHERE patient_id = 1 
ORDER BY created_at DESC;
```

**Verify request is eligible:**
- Status != 'Completed'
- study_instance_uid IS NULL

### Issue: Docker networking

**Test host connectivity from container:**
```bash
docker exec emr-orthanc ping host.docker.internal
docker exec emr-orthanc curl http://host.docker.internal:8000/api/orthanc/test
```

## Advanced Configuration

### Custom Patient ID Mapping

If your DICOM PatientID doesn't match hospital_no, modify the webhook controller:

```php
// Option 1: Use different field
$patient = Patient::where('mrn', $validated['patient_id'])->first();

// Option 2: Parse PatientID
$hospitalNo = substr($validated['patient_id'], 0, 8); // Extract first 8 chars
$patient = Patient::where('hospital_no', $hospitalNo)->first();

// Option 3: Use patient name matching
$patientName = $validated['patient_name'] ?? null;
// ... implement name matching logic
```

### Multiple Modalities

Add modality-specific logic:

```php
// In webhook controller
if ($validated['modality'] === 'CT') {
    // CT-specific handling
} elseif ($validated['modality'] === 'MR') {
    // MRI-specific handling
}
```

### Authentication

Add bearer token validation:

```php
// In OrthancWebhookController
public function studyUploaded(Request $request)
{
    $token = $request->bearerToken();
    if ($token !== config('services.orthanc.api_token')) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    // ... rest of code
}
```

Add to `config/services.php`:
```php
'orthanc' => [
    'api_token' => env('ORTHANC_API_TOKEN'),
],
```

## Production Considerations

### Security

1. **Enable Orthanc authentication:**
```json
{
  "AuthenticationEnabled": true,
  "RegisteredUsers": {
    "admin": "secure-password-here"
  }
}
```

2. **Use HTTPS:**
   - Set up reverse proxy (nginx/Apache)
   - Configure SSL certificates
   - Update endpoints to use https://

3. **Secure API token:**
   - Generate strong random token
   - Store in .env, never commit
   - Rotate periodically

### Performance

1. **Increase concurrent jobs:**
```json
{
  "ConcurrentJobs": 4
}
```

2. **Configure storage limits:**
```json
{
  "MaximumStorageSize": 10737418240,  // 10 GB in bytes
  "MaximumPatientCount": 1000
}
```

3. **Enable compression:**
```json
{
  "StorageCompression": true
}
```

### Monitoring

1. **Add logging middleware:**
```php
Route::post('study-uploaded', [OrthancWebhookController::class, 'studyUploaded'])
    ->middleware('log.requests');
```

2. **Set up alerts:**
   - Monitor Orthanc disk usage
   - Alert on webhook failures
   - Track processing times

### Backup

```bash
# Backup Orthanc database
docker exec emr-orthanc tar czf /tmp/orthanc-backup.tar.gz /var/lib/orthanc/db
docker cp emr-orthanc:/tmp/orthanc-backup.tar.gz ./backups/

# Restore
docker cp ./backups/orthanc-backup.tar.gz emr-orthanc:/tmp/
docker exec emr-orthanc tar xzf /tmp/orthanc-backup.tar.gz -C /
```

## Useful Commands

```bash
# View Orthanc logs
docker-compose -f docker-compose.orthanc.yml logs -f orthanc

# Restart Orthanc (reload Lua script)
docker-compose -f docker-compose.orthanc.yml restart orthanc

# Access Orthanc shell
docker exec -it emr-orthanc bash

# Check Orthanc statistics
curl http://localhost:8042/statistics

# List all studies
curl http://localhost:8042/studies

# Get study details
curl http://localhost:8042/studies/{study-id}

# Delete study
curl -X DELETE http://localhost:8042/studies/{study-id}
```

## Resources

- [Orthanc Documentation](https://book.orthanc-server.com/)
- [Orthanc Lua Scripting](https://book.orthanc-server.com/users/lua.html)
- [OHIF Viewer](https://docs.ohif.org/)
- [DICOM Standard](https://www.dicomstandard.org/)

## Support

For issues:
1. Check Orthanc logs
2. Check Laravel logs
3. Verify network connectivity
4. Test webhook endpoint manually
5. Review DICOM tags in Orthanc UI
