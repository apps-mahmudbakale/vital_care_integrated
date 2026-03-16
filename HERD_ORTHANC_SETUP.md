# Orthanc + Laravel Herd Setup Guide

## Understanding the Setup

You're using **Laravel Herd** which means:
- Your EMR runs at: `http://emr.test`
- Herd handles PHP/Laravel automatically
- No need for `php artisan serve`

## How It Works

```
┌─────────────────┐
│  DICOM Modality │  (X-Ray machine, CT scanner, etc.)
│  (Hospital)     │
└────────┬────────┘
         │ DICOM Protocol (Port 4242)
         ↓
┌─────────────────┐
│    Orthanc      │  Running in Docker
│  (DICOM Server) │  http://localhost:8042
└────────┬────────┘
         │ HTTP POST (Lua Script)
         ↓
┌─────────────────┐
│  Laravel Herd   │  Your EMR System
│   (emr.test)    │  http://emr.test
└─────────────────┘
```

## Step-by-Step Flow

### 1. DICOM Upload
- Radiology technician uploads X-Ray images to Orthanc
- Images contain DICOM tags: PatientID, StudyInstanceUID, etc.

### 2. Orthanc Processes
- Orthanc receives and stores the images
- Lua script is triggered automatically
- Script extracts: PatientID and StudyInstanceUID

### 3. Lua Script Sends Data
- Makes HTTP POST to: `http://emr.test/api/orthanc/debug`
- Sends JSON with patient and study information

### 4. Laravel Receives
- Your EMR receives the webhook
- Shows all data in debug page
- Logs to `storage/logs/orthanc-debug.log`

## Quick Setup

### 1. Update Lua Script

The script is already configured for Herd:
```lua
local EMR_ENDPOINT = 'http://emr.test/api/orthanc/debug'
```

### 2. Start Orthanc

```bash
docker-compose -f docker-compose.orthanc.yml up -d
```

### 3. Verify Endpoints

Test that your Laravel endpoint is accessible:

```bash
# From your terminal (should work)
curl http://emr.test/api/orthanc/test

# From Orthanc container (this is what matters)
docker exec emr-orthanc curl http://emr.test/api/orthanc/test
```

### 4. Test the Debug Endpoint

#### Option A: Browser Test
Open in your browser:
```
http://emr.test/api/orthanc/debug
```

You should see a nice debug page.

#### Option B: cURL Test
```bash
curl -X POST http://emr.test/api/orthanc/debug \
  -H "Content-Type: application/json" \
  -d '{
    "study_instance_uid": "1.2.3.4.5.test",
    "patient_id": "HN000123",
    "study_date": "20260312",
    "modality": "CR"
  }'
```

## Testing with Real DICOM

### Method 1: Orthanc Web UI

1. Open Orthanc: `http://localhost:8042`
2. Click "Upload" button
3. Select DICOM files (.dcm)
4. Wait 10 seconds (StableAge)
5. Check Orthanc logs:
   ```bash
   docker logs emr-orthanc
   ```
6. Look for "Notifying EMR system..."
7. Check your debug page or logs

### Method 2: DICOM Send Tool

If you have DICOM tools installed:

```bash
# Using dcm4che
storescu -c ORTHANC@localhost:4242 /path/to/dicom/files/

# Using DCMTK
dcmsend localhost 4242 /path/to/dicom/files/*.dcm
```

## What You'll See

### In Orthanc Logs
```bash
docker logs -f emr-orthanc
```

Output:
```
===========================================
New stable study received: abc123
===========================================
Study Instance UID: 1.2.840.113619.2.55.3.12345
Patient ID: HN000123
Study Date: 20260312
Study Description: Chest X-Ray
Modality: CR
Notifying EMR system...
Payload: {"study_instance_uid":"1.2.840.113619.2.55.3.12345",...}
EMR notification successful
Response: <!DOCTYPE html>...
===========================================
```

### In Laravel Logs
```bash
tail -f storage/logs/orthanc-debug.log
```

Output:
```
================================================================================
ORTHANC WEBHOOK DEBUG - 2026-03-12 15:30:45
================================================================================
{
    "timestamp": "2026-03-12 15:30:45",
    "method": "POST",
    "url": "http://emr.test/api/orthanc/debug",
    "post_data": {
        "study_instance_uid": "1.2.840.113619.2.55.3.12345",
        "patient_id": "HN000123",
        "study_date": "20260312",
        "study_description": "Chest X-Ray",
        "modality": "CR"
    }
}
================================================================================
```

### In Browser
Visit `http://emr.test/api/orthanc/debug` to see formatted HTML with all the data.

## Troubleshooting

### Issue: Orthanc can't reach emr.test

**Problem:** Docker container can't resolve `emr.test`

**Solution 1:** Add to Docker's extra_hosts

Update `docker-compose.orthanc.yml`:
```yaml
services:
  orthanc:
    extra_hosts:
      - "emr.test:host-gateway"
```

Then restart:
```bash
docker-compose -f docker-compose.orthanc.yml down
docker-compose -f docker-compose.orthanc.yml up -d
```

**Solution 2:** Use host.docker.internal (already configured)

The docker-compose file already has:
```yaml
extra_hosts:
  - "host.docker.internal:host-gateway"
```

So you can also use:
```lua
local EMR_ENDPOINT = 'http://host.docker.internal/api/orthanc/debug'
```

But you need to make sure Herd is listening on all interfaces.

**Solution 3:** Use your machine's IP address

Find your IP:
```bash
# macOS
ipconfig getifaddr en0

# Linux
hostname -I | awk '{print $1}'
```

Then use:
```lua
local EMR_ENDPOINT = 'http://192.168.1.100/api/orthanc/debug'
```

### Issue: Connection refused

**Test from Orthanc container:**
```bash
# Test if emr.test is reachable
docker exec emr-orthanc ping emr.test

# Test if endpoint responds
docker exec emr-orthanc curl -v http://emr.test/api/orthanc/test
```

**Check Herd status:**
```bash
herd status
```

### Issue: No data received

**Check Laravel logs:**
```bash
tail -f storage/logs/laravel.log
```

**Check Orthanc logs:**
```bash
docker logs emr-orthanc | grep -A 10 "New stable study"
```

## Recommended Configuration

For Laravel Herd, I recommend using your machine's IP address:

### 1. Find Your IP
```bash
ipconfig getifaddr en0
# Example output: 192.168.1.100
```

### 2. Update Lua Script
```lua
local EMR_ENDPOINT = 'http://192.168.1.100/api/orthanc/debug'
```

### 3. Restart Orthanc
```bash
docker-compose -f docker-compose.orthanc.yml restart orthanc
```

This is the most reliable method because:
- Doesn't depend on DNS resolution
- Works with Herd's default configuration
- No need to modify Docker networking

## Testing Checklist

- [ ] Herd is running: `herd status`
- [ ] EMR accessible: `curl http://emr.test`
- [ ] Orthanc running: `docker ps | grep orthanc`
- [ ] Debug endpoint works: `curl http://emr.test/api/orthanc/debug`
- [ ] Orthanc can reach EMR: `docker exec emr-orthanc curl http://emr.test/api/orthanc/test`
- [ ] Upload test DICOM to Orthanc
- [ ] Check Orthanc logs: `docker logs emr-orthanc`
- [ ] Check Laravel logs: `tail -f storage/logs/orthanc-debug.log`
- [ ] View debug page: `http://emr.test/api/orthanc/debug`

## Next Steps

Once you confirm the debug endpoint receives data:

1. **Verify the data format** - Check that PatientID matches your hospital_no format
2. **Switch to production endpoint** - Change Lua script to use `/api/orthanc/study-uploaded`
3. **Test with real patient** - Create a radiology request, upload DICOM with matching PatientID
4. **Verify auto-update** - Check that StudyInstanceUID is automatically assigned

## Quick Commands

```bash
# Start Orthanc
docker-compose -f docker-compose.orthanc.yml up -d

# View Orthanc logs
docker logs -f emr-orthanc

# View Laravel logs
tail -f storage/logs/orthanc-debug.log

# Test endpoint from Orthanc
docker exec emr-orthanc curl http://emr.test/api/orthanc/test

# Restart Orthanc (reload Lua script)
docker-compose -f docker-compose.orthanc.yml restart orthanc

# Stop Orthanc
docker-compose -f docker-compose.orthanc.yml down
```

## Summary

The flow is simple:
1. **DICOM images** → Orthanc (Port 4242)
2. **Lua script** extracts data
3. **HTTP POST** to `http://emr.test/api/orthanc/debug`
4. **Laravel** receives and displays data
5. **You verify** everything works correctly

The key is making sure Orthanc (running in Docker) can reach your Herd site (emr.test). Using your machine's IP address is usually the most reliable approach.
