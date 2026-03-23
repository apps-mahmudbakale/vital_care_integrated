<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DicomUploadController extends Controller
{
    private $orthancUrl;

    public function __construct()
    {
        $this->orthancUrl = env('ORTHANC_URL', 'http://15.224.62.40:8042');
    }

    /**
     * Upload DICOM file(s) to Orthanc
     */
    public function upload(Request $request)
    {
        // Bump PHP execution time for large uploads
        set_time_limit(300);

        // Check if Orthanc is configured
        if (!env('ORTHANC_URL') && env('ORTHANC_URL') !== 'http://127.0.0.1:8042') {
            return response()->json([
                'success' => false,
                'message' => 'DICOM upload service is not configured. Please set ORTHANC_URL in your environment variables or start the Orthanc service.',
            ], 503);
        }

        $request->validate([
            'dicom_file' => 'required|file|mimes:dcm,zip|max:712000', // Max 500MB
            'radiology_request_id' => 'nullable|exists:radiology_requests,id',
            'ris_order_id' => 'nullable|exists:ris_orders,id',
        ]);

        try {
            $file = $request->file('dicom_file');

            Log::info('Uploading DICOM to Orthanc', [
                'filename' => $file->getClientOriginalName(),
                'size'     => $file->getSize(),
                'mime'     => $file->getMimeType(),
                'radiology_request_id' => $request->radiology_request_id,
                'ris_order_id'         => $request->ris_order_id,
            ]);

            // Stream the file directly to Orthanc instead of loading into memory
            $stream = fopen($file->getRealPath(), 'r');

            $response = Http::timeout(300)
                ->withHeaders(['Content-Type' => 'application/dicom'])
                ->withBody($stream, 'application/dicom')
                ->post($this->orthancUrl . '/instances');

            if ($response->successful()) {
                if (is_resource($stream)) fclose($stream);
                $result = $response->json();
                
                Log::info('DICOM upload successful', $result);

                // Get Patient ID and Study Instance UID from Orthanc
                $patientOrthancId = $result[0]['ParentPatient'] ?? null;
                $studyId = $result[0]['ParentStudy'] ?? null;
                $studyInstanceUID = null;
                $patientId = null;

                // dd($result[0]['ParentPatient']);

                // Get Patient ID from Orthanc
                if ($patientOrthancId) {
                    try {
                        $patientResponse = Http::timeout(10)->get($this->orthancUrl . '/patients/' . $patientOrthancId);
                        if ($patientResponse->successful()) {
                            $patientData = $patientResponse->json();
                            $patientId = $patientData['MainDicomTags']['PatientID'] ?? null;
                            
                            Log::info('Retrieved Patient ID from Orthanc', [
                                'patient_orthanc_id' => $patientOrthancId,
                                'patient_id' => $patientId,
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::warning('Failed to retrieve Patient ID: ' . $e->getMessage());
                    }
                }

                // Get Study Instance UID from Orthanc
                if ($studyId) {
                    try {
                        $studyResponse = Http::timeout(10)->get($this->orthancUrl . '/studies/' . $studyId);
                        if ($studyResponse->successful()) {
                            $studyData = $studyResponse->json();
                            $studyInstanceUID = $studyData['MainDicomTags']['StudyInstanceUID'] ?? null;
                            
                            Log::info('Retrieved Study Instance UID', [
                                'study_id' => $studyId,
                                'study_instance_uid' => $studyInstanceUID,
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::warning('Failed to retrieve Study Instance UID: ' . $e->getMessage());
                    }
                }

                // Link to radiology request if provided
                if ($request->radiology_request_id && $studyInstanceUID) {
                    $radiologyRequest = \App\Models\RadiologyRequest::find($request->radiology_request_id);
                    if ($radiologyRequest) {
                        $radiologyRequest->update([
                            'study_instance_uid' => $studyInstanceUID,
                        ]);
                        
                        Log::info('Linked Study Instance UID to radiology request', [
                            'radiology_request_id' => $request->radiology_request_id,
                            'study_instance_uid' => $studyInstanceUID,
                        ]);
                    }
                }

                // Link to RIS order if provided
                if ($request->ris_order_id && $studyInstanceUID) {
                    $risOrder = \App\Models\RisOrder::find($request->ris_order_id);
                    if ($risOrder) {
                        $risOrder->update([
                            'study_instance_uid' => $studyInstanceUID,
                        ]);

                        Log::info('Linked Study Instance UID to RIS order', [
                            'ris_order_id' => $request->ris_order_id,
                            'study_instance_uid' => $studyInstanceUID,
                        ]);
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'DICOM file uploaded successfully' . ($studyInstanceUID ? ' and linked to request' : ''),
                    'data' => $result,
                    'orthanc_id' => $result['ID'] ?? null,
                    'patient_orthanc_id' => $patientOrthancId,
                    'patient_id' => $patientId,
                    'study_orthanc_id' => $studyId,
                    'study_instance_uid' => $studyInstanceUID,
                ]);
            } else {
                if (is_resource($stream)) fclose($stream);
                Log::error('Orthanc upload failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to upload to Orthanc: ' . $response->body(),
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('DICOM upload error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get Orthanc server status
     */
    public function status()
    {
        try {
            $response = Http::timeout(5)->get($this->orthancUrl . '/system');

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'status' => 'online',
                    'data' => $response->json(),
                ]);
            }

            return response()->json([
                'success' => false,
                'status' => 'offline',
                'message' => 'Orthanc server not responding',
            ], 503);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status' => 'offline',
                'message' => $e->getMessage(),
            ], 503);
        }
    }
}
