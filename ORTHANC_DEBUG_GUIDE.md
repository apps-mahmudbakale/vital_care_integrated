# Orthanc Debug Endpoint Guide

## Overview

The debug endpoint captures and displays all data sent from the Orthanc Lua callback, making it easy to see exactly what information is being transmitted.

## Debug Endpoint

**URL:** `http://localhost:8000/api/orthanc/debug`

**Methods:** GET, POST, PUT, DELETE, PATCH (accepts any method)

**Authentication:** None required (for debugging)

## Features

### 1. Visual HTML Display
- Beautiful dark-themed interface
- Syntax-highlighted JSON
- Organized sections for easy reading
- Copy-to-clipboard buttons

### 2. Comprehensive Data Capture
- Request method and URL
- IP address and user agent
- All HTTP headers
- POST data (parsed)
- Raw request body
- JSON decoded body
- Query parameters
- Timestamp

### 3. Persistent Logging
- Saves to `storage/logs/orthanc-debug.log`
- Also logs to `storage/logs/laravel.log`
- Formatted with timestamps
- Easy to grep and search

## Testing Methods

### Method 1: Browser Test

Simply visit in your browser:
```
http://localhost:8000/api/orthanc/debug
```

You'll see a formatted page showing the GET request details.

### Method 2: cURL Test (Simulate Orthanc)

```bash
curl -X POST http://localhost:8000/api/orthanc/debug \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer test-token-123" \
  -H "X-Orthanc-Source: lua-callback" \
  -d '{
    "study_instance_uid": "1.2.840.113619.2.55.3.test.12345",
    "patient_id": "HN000123",
    "study_date": "20260312",
    "study_description": "Chest X-Ray PA and Lateral",
    "modality": "CR",
    "timestamp": "2026-03-12 15:30:45",
    "source": "orthanc-lua-callback"
  }'
```

### Method 3: Orthanc Lua Script (Automatic)

When `DEBUG_MODE = true` in the Lua script, every study upload will automatically send data to both:
1. Debug endpoint: `/api/orthanc/debug`
2. Production endpoint: `/api/orthanc/study-uploaded`

## What You'll See

### In Browser

A formatted HTML page with sections:

1. **Request Information**
   - HTTP method
   - Full URL
   - IP address
   - User agent
   - Content type

2. **POST Data (Parsed)**
   - Key-value pairs
   - Highlighted values
   - JSON formatted

3. **JSON Decoded Body**
   - Pretty-printed JSON
   - Copy button

4. **Raw Request Body**
   - Exact bytes received
   - Useful for debugging encoding issues

5. **Request Headers**
   - All HTTP headers
   - Authorization tokens
   - Custom headers

6. **Complete Debug Dump**
   - Everything in one JSON object
   - Copy all button

### In Log Files

#### storage/logs/orthanc-debug.log
```
================================================================================
ORTHANC WEBHOOK DEBUG - 2026-03-12 15:30:45
================================================================================
{
    "timestamp": "2026-03-12 15:30:45",
    "method": "POST",
    "url": "http://localhost:8000/api/orthanc/debug",
    "ip": "172.17.0.1",
    "user_agent": "Orthanc/1.12.0",
    "headers": {
        "content-type": ["application/json"],
        "authorization": ["Bearer test-token-123"]
    },
    "post_data": {
        "study_instance_uid": "1.2.840.113619.2.55.3.test.12345",
        "patient_id": "HN000123",
        "study_date": "20260312",
        "study_description": "Chest X-Ray PA and Lateral",
        "modality": "CR"
    }
}
================================================================================
```

## Lua Script Configuration

### Enable Debug Mode

In `orthanc/orthanc-callback.lua`:

```lua
local DEBUG_MODE = true  -- Enable debug endpoint
```

### Disable Debug Mode (Production)

```lua
local DEBUG_MODE = false  -- Disable debug endpoint
```

## Common Use Cases

### 1. Verify Orthanc Can Reach Laravel

```bash
# From Orthanc container
docker exec emr-orthanc curl http://host.docker.internal:8000/api/orthanc/debug
```

Expected: HTML page or JSON response

### 2. Check What Data Orthanc Sends

1. Upload DICOM to Orthanc
2. Check Orthanc logs: `docker logs emr-orthanc`
3. Look for "DEBUG MODE: Sending to debug endpoint..."
4. Visit debug log: `tail -f storage/logs/orthanc-debug.log`

### 3. Verify JSON Format

```bash
curl -X POST http://localhost:8000/api/orthanc/debug \
  -H "Content-Type: application/json" \
  -d '{"test": "data"}'
```

Check if JSON is properly parsed in the response.

### 4. Test Headers

```bash
curl -X POST http://localhost:8000/api/orthanc/debug \
  -H "Authorization: Bearer my-token" \
  -H "X-Custom-Header: test-value" \
  -d '{"data": "test"}'
```

Verify headers appear in the "Request Headers" section.

## Troubleshooting

### Issue: Debug endpoint returns 404

**Check route:**
```bash
php artisan route:list | grep orthanc
```

Should show:
```
POST|GET|... api/orthanc/debug
```

### Issue: No data in logs

**Check permissions:**
```bash
chmod -R 775 storage/logs
chown -R www-data:www-data storage/logs
```

**Check log file exists:**
```bash
touch storage/logs/orthanc-debug.log
chmod 664 storage/logs/orthanc-debug.log
```

### Issue: Orthanc can't reach endpoint

**Test from Orthanc container:**
```bash
docker exec emr-orthanc curl -v http://host.docker.internal:8000/api/orthanc/debug
```

**Check Docker network:**
```bash
docker network inspect emr-network
```

### Issue: JSON not parsing

**Check Content-Type header:**
```bash
curl -X POST http://localhost:8000/api/orthanc/debug \
  -H "Content-Type: application/json" \
  -d '{"test": "data"}' \
  -v
```

Look for `Content-Type: application/json` in request headers.

## Viewing Logs

### Real-time monitoring

```bash
# Watch debug log
tail -f storage/logs/orthanc-debug.log

# Watch Laravel log
tail -f storage/logs/laravel.log

# Watch Orthanc log
docker logs -f emr-orthanc
```

### Search logs

```bash
# Find all debug entries
grep "ORTHANC DEBUG WEBHOOK" storage/logs/laravel.log

# Find specific patient
grep "HN000123" storage/logs/orthanc-debug.log

# Find specific study
grep "1.2.840.113619" storage/logs/orthanc-debug.log
```

### Clear logs

```bash
# Clear debug log
> storage/logs/orthanc-debug.log

# Clear Laravel log
> storage/logs/laravel.log
```

## Security Notes

### Production Deployment

1. **Disable debug endpoint:**
   ```php
   // In routes/web.php - comment out or remove:
   // Route::any('debug', [OrthancWebhookController::class, 'debug']);
   ```

2. **Or add authentication:**
   ```php
   Route::any('debug', [OrthancWebhookController::class, 'debug'])
       ->middleware('auth:api');
   ```

3. **Set DEBUG_MODE = false in Lua script**

4. **Restrict by IP:**
   ```php
   Route::any('debug', [OrthancWebhookController::class, 'debug'])
       ->middleware('ip.whitelist:127.0.0.1,172.17.0.0/16');
   ```

### Sensitive Data

The debug endpoint logs ALL data including:
- Authorization tokens
- Patient information
- IP addresses
- User agents

**Never expose this endpoint publicly without authentication!**

## Quick Reference

| Action | Command |
|--------|---------|
| View in browser | `http://localhost:8000/api/orthanc/debug` |
| Test with cURL | `curl -X POST http://localhost:8000/api/orthanc/debug -d '{"test":"data"}'` |
| Watch debug log | `tail -f storage/logs/orthanc-debug.log` |
| Clear debug log | `> storage/logs/orthanc-debug.log` |
| Check routes | `php artisan route:list \| grep orthanc` |
| Test from Docker | `docker exec emr-orthanc curl http://host.docker.internal:8000/api/orthanc/debug` |

## Example Output

When you POST data to the debug endpoint, you'll see something like:

```json
{
  "timestamp": "2026-03-12 15:30:45",
  "method": "POST",
  "url": "http://localhost:8000/api/orthanc/debug",
  "ip": "172.17.0.1",
  "post_data": {
    "study_instance_uid": "1.2.840.113619.2.55.3.test.12345",
    "patient_id": "HN000123",
    "study_date": "20260312",
    "study_description": "Chest X-Ray",
    "modality": "CR",
    "timestamp": "2026-03-12 15:30:45",
    "source": "orthanc-lua-callback"
  },
  "headers": {
    "content-type": ["application/json"],
    "authorization": ["Bearer test-token-123"],
    "x-orthanc-source": ["lua-callback"]
  }
}
```

This confirms:
- ✓ Orthanc can reach Laravel
- ✓ JSON is properly formatted
- ✓ All expected fields are present
- ✓ Headers are transmitted correctly

## Next Steps

After verifying the debug endpoint works:

1. Upload real DICOM to Orthanc
2. Check debug logs for actual data
3. Verify PatientID matches your hospital_no format
4. Test the production endpoint with real data
5. Disable debug mode in production
