<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrthancWebhookController extends Controller
{
    /**
     * Handle study uploaded notification from Orthanc
     */
    public function studyUploaded(Request $request)
    {
        Log::info('Orthanc webhook received', $request->all());

        $validated = $request->validate([
            'study_instance_uid' => 'required|string',
            'patient_id' => 'required|string',
            'study_date' => 'nullable|string',
            'study_description' => 'nullable|string',
            'modality' => 'nullable|string',
        ]);

        try {
            // Find patient by hospital number (PatientID in DICOM)
            $patient = Patient::where('hospital_no', $validated['patient_id'])->first();

            if (!$patient) {
                Log::warning('Patient not found for PatientID: ' . $validated['patient_id']);
                return response()->json([
                    'success' => false,
                    'message' => 'Patient not found with hospital number: ' . $validated['patient_id']
                ], 404);
            }

            // Find radiology request(s) for this patient that don't have a study UID yet
            $radiologyRequests = RadiologyRequest::where('patient_id', $patient->id)
                ->whereNull('study_instance_uid')
                ->where('status', '!=', 'Completed')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($radiologyRequests->isEmpty()) {
                Log::info('No pending radiology requests found for patient: ' . $patient->hospital_no);
                
                // Still return success but with info message
                return response()->json([
                    'success' => true,
                    'message' => 'Study received but no pending radiology requests found',
                    'patient_id' => $patient->id,
                    'patient_name' => $patient->user->FullName(),
                ]);
            }

            // Update the most recent request with the study UID
            $request = $radiologyRequests->first();
            $request->update([
                'study_instance_uid' => $validated['study_instance_uid'],
                'status' => 'In Progress'
            ]);

            Log::info('Updated radiology request', [
                'request_id' => $request->id,
                'study_uid' => $validated['study_instance_uid'],
                'patient' => $patient->hospital_no
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Study UID assigned to radiology request',
                'radiology_request_id' => $request->id,
                'patient_id' => $patient->id,
                'patient_name' => $patient->user->FullName(),
                'study_instance_uid' => $validated['study_instance_uid'],
            ]);

        } catch (\Exception $e) {
            Log::error('Error processing Orthanc webhook: ' . $e->getMessage(), [
                'exception' => $e,
                'request_data' => $validated
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error processing webhook: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Debug endpoint - dumps all received data
     */
    public function debug(Request $request)
    {
        $timestamp = now()->toDateTimeString();
        
        // Capture everything
        $debugData = [
            'timestamp' => $timestamp,
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'headers' => $request->headers->all(),
            'query_params' => $request->query(),
            'post_data' => $request->all(),
            'raw_body' => $request->getContent(),
            'json_decoded' => json_decode($request->getContent(), true),
            'content_type' => $request->header('Content-Type'),
            'authorization' => $request->header('Authorization'),
        ];

        // Log to Laravel log
        Log::channel('single')->info('=== ORTHANC DEBUG WEBHOOK ===', $debugData);

        // Also save to a dedicated debug file
        $debugFile = storage_path('logs/orthanc-debug.log');
        $logEntry = "\n" . str_repeat('=', 80) . "\n";
        $logEntry .= "ORTHANC WEBHOOK DEBUG - " . $timestamp . "\n";
        $logEntry .= str_repeat('=', 80) . "\n";
        $logEntry .= json_encode($debugData, JSON_PRETTY_PRINT) . "\n";
        $logEntry .= str_repeat('=', 80) . "\n";
        
        file_put_contents($debugFile, $logEntry, FILE_APPEND);

        // Return formatted HTML response for browser viewing
        return response()->view('orthanc.debug', ['data' => $debugData])
            ->header('Content-Type', 'text/html');
    }

    /**
     * Test endpoint to verify webhook is accessible
     */
    public function test()
    {
        return response()->json([
            'success' => true,
            'message' => 'Orthanc webhook endpoint is accessible',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
