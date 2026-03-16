<?php

namespace App\Http\Controllers;

use App\Models\LabRequest;
use App\Models\LabAiReport;
use App\Services\LabAiInterpreterService;
use Illuminate\Http\Request;

class LabAiController extends Controller
{
    protected $aiService;

    public function __construct(LabAiInterpreterService $aiService)
    {
        $this->aiService = $aiService;
        // Middleware to ensure only authorized users can access
        // $this->middleware(['permission:approve-lab-results'])->except(['show']); 
    }

    public function generate(LabRequest $labRequest)
    {
        // Authorization check
       

        // Check if report already exists and is approved
        $existingReport = LabAiReport::where('lab_request_id', $labRequest->id)->first();
        if ($existingReport && $existingReport->status === 'approved') {
            return back()->with('error', 'Approved AI report already exists.');
        }

        try {
            $data = $this->aiService->generate($labRequest);
            
            LabAiReport::updateOrCreate(
                ['lab_request_id' => $labRequest->id],
                array_merge($data, ['status' => 'draft'])
            );

            return back()->with('success', 'AI Draft generated successfully. Please review.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to generate AI report: ' . $e->getMessage());
        }
    }

    public function analyze(Request $request)
    {
        $validated = $request->validate([
            'test_name' => 'required|string',
            'results' => 'required|array',
            'results.*.parameter' => 'required|string',
            'results.*.value' => 'required',
            'results.*.unit' => 'nullable|string',
            'results.*.reference' => 'nullable|string',
            'patient_context' => 'nullable|array',
        ]);

        try {
            $patientContext = (object) ($validated['patient_context'] ?? []);

            $analysis = $this->aiService->generateFromData(
                $validated['test_name'],
                $validated['results'],
                $patientContext
            );

            return response()->json([
                'success' => true,
                'analysis' => $analysis
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'AI Analysis failed: ' . $e->getMessage()
            ], 500);
        }
    }

    public function approve(LabAiReport $report)
    {
        // Authorization check (can be done via gates/policies)
        if (!auth()->user()->hasRole(['Doctor', 'Pathologist', 'Admin'])) {
             return back()->with('error', 'Unauthorized action.');
        }

        $report->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'AI Report approved.');
    }

    public function reject(LabAiReport $report)
    {
        if (!auth()->user()->hasRole(['Doctor', 'Pathologist', 'Admin'])) {
             return back()->with('error', 'Unauthorized action.');
        }

        $report->update(['status' => 'rejected']);
        
        return back()->with('success', 'AI Report rejected.');
    }
    
    public function update(Request $request, LabAiReport $report)
    {
        // Authorization check
      

        if ($report->status === 'approved') {
             return back()->with('error', 'Cannot edit approved report.');
        }
        
        $report->update($request->only(['technical_comment', 'clinical_interpretation', 'patient_explanation']));
        return back()->with('success', 'AI Draft updated.');
    }
}
