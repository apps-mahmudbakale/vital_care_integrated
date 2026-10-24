<?php

namespace App\Services;

use App\Exceptions\DicomUploadException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes DICOM studies to the Orthanc PACS and resolves the identifiers
 * Orthanc reports back for the stored study.
 */
class DicomUploadService
{
    public function isConfigured(): bool
    {
        return $this->baseUrl() !== '';
    }

    /**
     * Store a DICOM file in Orthanc and resolve its identifiers.
     *
     * @return array{response: array, patient_orthanc_id: ?string, patient_id: ?string, study_orthanc_id: ?string, study_instance_uid: ?string}
     *
     * @throws DicomUploadException
     */
    public function store(UploadedFile $file): array
    {
        if (! $this->isConfigured()) {
            throw DicomUploadException::notConfigured();
        }

        Log::info('Uploading DICOM to Orthanc', [
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ]);

        $stream = fopen($file->getRealPath(), 'r');

        try {
            $response = Http::timeout(config('orthanc.upload_timeout'))
                ->withHeaders(['Content-Type' => 'application/dicom'])
                ->withBody($stream, 'application/dicom')
                ->post($this->baseUrl().'/instances');
        } catch (Throwable $e) {
            throw DicomUploadException::transportFailed($e->getMessage());
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (! $response->successful()) {
            Log::error('Orthanc upload failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw DicomUploadException::storeFailed($response->status(), $response->body());
        }

        $result = $response->json();
        Log::info('DICOM upload successful', $result);

        $patientOrthancId = $result[0]['ParentPatient'] ?? null;
        $studyOrthancId = $result[0]['ParentStudy'] ?? null;

        return [
            'response' => $result,
            'patient_orthanc_id' => $patientOrthancId,
            'patient_id' => $this->fetchTag($patientOrthancId, 'patients', 'PatientID'),
            'study_orthanc_id' => $studyOrthancId,
            'study_instance_uid' => $this->fetchTag($studyOrthancId, 'studies', 'StudyInstanceUID'),
        ];
    }

    /**
     * Upload a study and return its Study Instance UID, failing when Orthanc
     * accepted the file but no usable study came back.
     *
     * @throws DicomUploadException
     */
    public function storeAndResolveStudyUid(UploadedFile $file): string
    {
        $studyInstanceUid = $this->store($file)['study_instance_uid'];

        if (empty($studyInstanceUid)) {
            throw DicomUploadException::missingStudyInstanceUid();
        }

        return $studyInstanceUid;
    }

    /**
     * Check whether the Orthanc server is reachable.
     *
     * @return array{online: bool, message: ?string, data: ?array}
     */
    public function status(): array
    {
        if (! $this->isConfigured()) {
            return [
                'online' => false,
                'message' => 'ORTHANC_URL is not configured.',
                'data' => null,
            ];
        }

        try {
            $response = Http::timeout(5)->get($this->baseUrl().'/system');
        } catch (Throwable $e) {
            return ['online' => false, 'message' => $e->getMessage(), 'data' => null];
        }

        if ($response->successful()) {
            return ['online' => true, 'message' => null, 'data' => $response->json()];
        }

        return [
            'online' => false,
            'message' => 'Orthanc server not responding',
            'data' => null,
        ];
    }

    /**
     * Read a MainDicomTag off an Orthanc resource, tolerating read failures.
     */
    private function fetchTag(?string $orthancId, string $resource, string $tag): ?string
    {
        if (empty($orthancId)) {
            return null;
        }

        try {
            $response = Http::timeout(config('orthanc.metadata_timeout'))
                ->get($this->baseUrl().'/'.$resource.'/'.$orthancId);
        } catch (Throwable $e) {
            Log::warning("Failed to read {$tag} from Orthanc: ".$e->getMessage());

            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        return $response->json()['MainDicomTags'][$tag] ?? null;
    }

    private function baseUrl(): string
    {
        return (string) config('orthanc.url');
    }
}
