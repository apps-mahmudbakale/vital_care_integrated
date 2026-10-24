<?php

namespace App\Exceptions;

use RuntimeException;

class DicomUploadException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self(
            'DICOM upload service is not configured. Please set ORTHANC_URL in your environment variables or start the Orthanc service.'
        );
    }

    public static function storeFailed(int $status, string $body): self
    {
        return new self("Failed to upload to Orthanc: {$body} (HTTP {$status})");
    }

    public static function missingStudyInstanceUid(): self
    {
        return new self('The uploaded study did not contain a Study Instance UID.');
    }

    public static function transportFailed(string $message): self
    {
        return new self("Could not reach the DICOM archive: {$message}");
    }
}
