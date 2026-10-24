<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Orthanc PACS Endpoint
    |--------------------------------------------------------------------------
    |
    | Base URL of the Orthanc REST API. Leave empty to disable DICOM
    | uploads entirely — order creation will then be rejected with a
    | configuration error rather than silently creating study-less orders.
    |
    */

    'url' => rtrim((string) env('ORTHANC_URL', ''), '/'),

    /*
    |--------------------------------------------------------------------------
    | Upload Constraints
    |--------------------------------------------------------------------------
    */

    'max_upload_kilobytes' => env('ORTHANC_MAX_UPLOAD_KB', 712000),

    'upload_timeout' => (int) env('ORTHANC_UPLOAD_TIMEOUT', 300),

    'metadata_timeout' => (int) env('ORTHANC_METADATA_TIMEOUT', 10),

];
