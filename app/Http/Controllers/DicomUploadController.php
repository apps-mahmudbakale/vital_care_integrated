<?php

namespace App\Http\Controllers;

use App\Exceptions\DicomUploadException;
use App\Models\RadiologyRequest;
use App\Models\RisOrder;
use App\Services\DicomUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DicomUploadController extends Controller
{
    public function __construct(
        private readonly DicomUploadService $dicom,
    ) {}

    /**
     * Upload DICOM file(s) to Orthanc and link the resulting study to the
     * given radiology request or RIS order.
     */
    public function upload(Request $request)
    {
        // Bump PHP execution time for large uploads
        set_time_limit(config('orthanc.upload_timeout') + 5);

        if (! $this->dicom->isConfigured()) {
            return response()->json([
                'success' => false,
                'message' => DicomUploadException::notConfigured()->getMessage(),
            ], 503);
        }

        $request->validate([
            'dicom_file' => ['required', 'file', 'mimes:dcm,zip', 'max:'.config('orthanc.max_upload_kilobytes')],
            'radiology_request_id' => 'nullable|exists:radiology_requests,id',
            'ris_order_id' => 'nullable|exists:ris_orders,id',
        ]);

        try {
            $result = $this->dicom->store($request->file('dicom_file'));
        } catch (DicomUploadException $e) {
            Log::error('DICOM upload error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        $studyInstanceUid = $result['study_instance_uid'];

        // Link to radiology request if provided
        if ($request->radiology_request_id && $studyInstanceUid) {
            $radiologyRequest = RadiologyRequest::find($request->radiology_request_id);

            $radiologyRequest?->update(['study_instance_uid' => $studyInstanceUid]);

            Log::info('Linked Study Instance UID to radiology request', [
                'radiology_request_id' => $request->radiology_request_id,
                'study_instance_uid' => $studyInstanceUid,
            ]);
        }

        // Link to RIS order if provided
        if ($request->ris_order_id && $studyInstanceUid) {
            $risOrder = RisOrder::find($request->ris_order_id);

            $risOrder?->update(['study_instance_uid' => $studyInstanceUid]);

            Log::info('Linked Study Instance UID to RIS order', [
                'ris_order_id' => $request->ris_order_id,
                'study_instance_uid' => $studyInstanceUid,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'DICOM file uploaded successfully'.($studyInstanceUid ? ' and linked to request' : ''),
            'data' => $result['response'],
            'orthanc_id' => $result['response']['ID'] ?? null,
            'patient_orthanc_id' => $result['patient_orthanc_id'],
            'patient_id' => $result['patient_id'],
            'study_orthanc_id' => $result['study_orthanc_id'],
            'study_instance_uid' => $studyInstanceUid,
        ]);
    }

    /**
     * Get Orthanc server status
     */
    public function status()
    {
        $status = $this->dicom->status();

        return response()->json([
            'success' => $status['online'],
            'status' => $status['online'] ? 'online' : 'offline',
            'message' => $status['message'],
            'data' => $status['data'],
        ], $status['online'] ? 200 : 503);
    }
}
