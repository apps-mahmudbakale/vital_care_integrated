# DICOM Upload Guide

This guide explains how to upload DICOM images to the Orthanc PACS server through the EMR system.

## Overview

The DICOM upload functionality is integrated directly into the Radiology Requests page. Radiographers can upload DICOM images (.dcm files or .zip archives) for specific radiology requests, and the system automatically links the Study Instance UID to the request.

## Upload Process

### 1. Navigate to Radiology Requests
- Go to **Radiology Requests** from the sidebar menu
- Find the request that needs images uploaded
- The request must NOT have a Study Instance UID yet

### 2. Upload Images
- Click the **three-dot menu** (⋮) on the request row
- Select **"Upload Images"** from the dropdown
- A modal will appear showing:
  - Patient information
  - Test name
  - File upload field

### 3. Select Files
- Click **"Choose File"** or drag and drop
- Supported formats:
  - `.dcm` - Single DICOM file
  - `.zip` - Multiple DICOM files in a ZIP archive
- Maximum file size: **500MB**

### 4. Upload to Orthanc
- Click **"Upload"** button
- Progress bar shows upload status
- The system will:
  1. Upload files to Orthanc PACS server
  2. Extract the Study Instance UID from Orthanc
  3. Automatically link the UID to the radiology request
  4. Update the request status

### 5. Verification
- After successful upload, the page refreshes
- The request will now have a Study Instance UID
- The **"Upload Images"** option disappears from the dropdown
- New options appear:
  - **"Record Result / Findings"** - For radiologists to add their report
  - **"Open in OHIF Viewer"** - To view the images

## Technical Details

### API Endpoint
```
POST /api/dicom/upload
```

### Request Parameters
- `dicom_file` (required) - The DICOM file or ZIP archive
- `radiology_request_id` (required) - The ID of the radiology request

### Response
```json
{
  "success": true,
  "message": "DICOM file uploaded successfully and linked to request",
  "orthanc_id": "instance-uuid",
  "patient_id": "patient-uuid",
  "study_id": "study-uuid",
  "study_instance_uid": "1.2.840.113619.2.55.3..."
}
```

## Workflow Integration

### Before Upload
- Request status: **Pending** or **Processing**
- Study Instance UID: **NULL**
- Available actions:
  - Upload Images
  - Add Study Instance UID (manual entry)
  - Edit request
  - Delete request

### After Upload
- Request status: **Processing**
- Study Instance UID: **Populated automatically**
- Available actions:
  - Record Result / Findings
  - Open in OHIF Viewer
  - View request
  - Print result (after approval)

## Orthanc Integration

The upload process communicates with Orthanc PACS server:

1. **Upload**: Files sent to `http://localhost:8042/instances`
2. **Retrieve Study**: System queries Orthanc for study details
3. **Extract UID**: Study Instance UID extracted from DICOM tags
4. **Link**: UID automatically saved to radiology request

## Error Handling

### Common Errors

**"Failed to upload to Orthanc"**
- Check if Orthanc server is running
- Verify Orthanc URL in `.env` file: `ORTHANC_URL=http://localhost:8042`
- Check Docker containers: `docker ps`

**"Upload failed: File too large"**
- Maximum file size is 500MB
- Consider splitting large studies into multiple uploads

**"Invalid file format"**
- Only `.dcm` and `.zip` files are accepted
- Ensure DICOM files have correct extension

### Troubleshooting

1. **Check Orthanc Status**
   ```bash
   curl http://localhost:8042/system
   ```

2. **View Upload Logs**
   ```bash
   tail -f storage/logs/laravel.log
   ```

3. **Restart Orthanc**
   ```bash
   docker-compose -f docker-compose.orthanc.yml restart
   ```

## Security

- Upload endpoint is protected by Laravel authentication
- Only authenticated users can upload files
- File type validation prevents malicious uploads
- File size limits prevent resource exhaustion

## Alternative: Manual UID Entry

If you already have images in Orthanc and know the Study Instance UID:

1. Click **"Add Study Instance UID"** from the dropdown
2. Enter the UID manually
3. Save

This is useful when:
- Images were uploaded directly to Orthanc
- Migrating existing studies
- Using external DICOM modalities

## Command Line Upload (Alternative)

You can also upload directly to Orthanc using curl:

```bash
# Single DICOM file
curl -X POST http://localhost:8042/instances \
  --data-binary @image.dcm

# ZIP archive with multiple files
curl -X POST http://localhost:8042/instances \
  --data-binary @multiple-files.zip
```

## Next Steps

After uploading images:
1. Radiologist opens the request
2. Views images in OHIF viewer
3. Records findings and diagnosis
4. System creates earning record for radiologist
5. Result is approved
6. Report can be printed

## Related Documentation

- [Orthanc Setup Guide](ORTHANC_SETUP_GUIDE.md)
- [Orthanc Debug Guide](ORTHANC_DEBUG_GUIDE.md)
- [Herd Orthanc Setup](HERD_ORTHANC_SETUP.md)
- [Radiologist Testing Guide](RADIOLOGIST_TESTING_GUIDE.md)
