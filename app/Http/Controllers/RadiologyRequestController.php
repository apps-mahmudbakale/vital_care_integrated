<?php

namespace App\Http\Controllers;

use App\Models\RadiologyRequest;
use App\Models\RadiologyResult;
use App\Settings\SystemSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\ServiceRequestHandler;

class RadiologyRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = RadiologyRequest::query()
            ->with(['patient.user', 'test', 'user', 'result']);

        // Search by Patient Name or Test Name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient.user', function ($sub) use ($search) {
                    $sub->where('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%");
                })->orWhereHas('test', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Filter by Status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by Priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $radiologyRequests = $query->latest()->paginate(20)->withQueryString();

        return view('radiology-requests.index', compact('radiologyRequests'));
    }

    public function create(\App\Models\Patient $patient)
    {
        return view('radiology-requests.create', compact('patient'));
    }

    public function store(Request $request)
    {
        // Handled by Livewire for now
    }

    public function show(RadiologyRequest $radiologyRequest)
    {
        if (request()->ajax()) {
            return view('radiology-requests.show-modal', compact('radiologyRequest'));
        }
        return view('radiology-requests.show', compact('radiologyRequest'));
    }

    public function edit(RadiologyRequest $radiologyRequest)
    {
        $radiologyTests = \App\Models\RadiologyTest::orderBy('name')->get();
        if (request()->ajax()) {
            return view('radiology-requests.edit-modal', compact('radiologyRequest', 'radiologyTests'));
        }
        return view('radiology-requests.edit', compact('radiologyRequest', 'radiologyTests'));
    }

    public function update(Request $request, RadiologyRequest $radiologyRequest)
    {
        $request->validate([
            'priority' => 'required',
            'status' => 'required',
        ]);

        $radiologyRequest->update($request->only('priority', 'status', 'request_note'));

        return redirect()->route('app.radiology-requests.index')->with('success', 'Radiology request updated successfully.');
    }

    public function destroy(RadiologyRequest $radiologyRequest, \Illuminate\Http\Request $request)
    {
        return $this->cancel($radiologyRequest, $request);
    }

    public function cancel(RadiologyRequest $radiologyRequest, \Illuminate\Http\Request $request)
    {
        if (in_array($radiologyRequest->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'This request can no longer be cancelled.');
        }

        $data = $request->validate(['reason' => 'required|string|max:500']);

        $radiologyRequest->update([
            'status' => 'cancelled',
            'cancellation_reason' => $data['reason'],
        ]);

        app(\App\Services\Billing\RequestChargeService::class)->voidForBillRef(
            $radiologyRequest->request_ref,
            'radiology',
            'Radiology request cancelled: ' . $data['reason']
        );

        return back()->with('success', 'Radiology request cancelled and charges reversed.');
    }

    public function addStudyUid(RadiologyRequest $radiologyRequest)
    {
        if (request()->ajax()) {
            return view('radiology-requests.add-study-uid-modal', compact('radiologyRequest'));
        }
        return view('radiology-requests.add-study-uid', compact('radiologyRequest'));
    }

    public function storeStudyUid(Request $request, RadiologyRequest $radiologyRequest)
    {
        $validationRules = [
            'study_instance_uid' => [
                'required',
                'string',
                'max:255',
                Rule::unique('radiology_requests', 'study_instance_uid')->ignore($radiologyRequest->id)
            ]
        ];

        $request->validate($validationRules);

        try {
            $updated = $radiologyRequest->update([
                'study_instance_uid' => $request->study_instance_uid
            ]);

            if (!$updated) {
                throw new \Exception('Failed to update the record');
            }

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Study Instance UID added successfully. You can now record findings.'
                ]);
            }

            return back()->with('success', 'Study Instance UID added successfully. You can now record findings.');
        } catch (\Exception $e) {
            \Log::error('StudyInstanceUID save error: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to save Study Instance UID: ' . $e->getMessage()
                ], 422);
            }
            
            return back()->withErrors(['study_instance_uid' => 'Failed to save Study Instance UID: ' . $e->getMessage()]);
        }
    }

    public function findings(RadiologyRequest $radiologyRequest)
    {
        $serviceHandler = new ServiceRequestHandler();
        $service = "Radiology:" . $radiologyRequest->test->name;
        $paid = $serviceHandler->isBilled($radiologyRequest->radiology_test_id, $service, $radiologyRequest->request_ref);
        if (!$paid) {
            return "<script>
                $('#global-modal').modal('hide');
                Swal.fire({
                    title: 'Payment Required!',
                    text: 'This service has not been paid for. Please ensure payment is confirmed before adding findings.',
                    icon: 'warning',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Understood'
                });
            </script>";
        }

        // Check if non-admin user has radiologist profile
        if (!auth()->user()->hasRole('admin')) {
            $hasRadiologistProfile = \App\Models\RadiologistProfile::where('user_id', auth()->id())
                ->where('is_active', true)
                ->exists();
            
            if (!$hasRadiologistProfile) {
                return "<script>
                    $('#global-modal').modal('hide');
                    Swal.fire({
                        title: 'Profile Required!',
                        text: 'You need an active radiologist profile to record findings. Please contact an administrator.',
                        icon: 'warning',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'Understood'
                    });
                </script>";
            }
        }
        
        $radiologyRequest->load(['patient.user', 'test', 'result']);
        return view('radiology-requests.findings', compact('radiologyRequest'));
    }

    public function addFindings(Request $request)
    {
        $request->validate([
            'radiology_request_id' => 'required|exists:radiology_requests,id',
            'radiologist_profile_id' => 'required|exists:radiologist_profiles,id',
            'findings' => 'required',
        ]);

        $radiologyRequest = RadiologyRequest::findOrFail($request->radiology_request_id);

        if (!$radiologyRequest->isPaid()) {
            return back()->with('error', 'Cannot save findings. Payment is required.');
        }

        if (!$radiologyRequest->study_instance_uid) {
            return back()->with('error', 'Study Instance UID is required before adding findings.');
        }

        $data = [
            'patient_id' => $radiologyRequest->patient_id,
            'radiology_test_id' => $radiologyRequest->radiology_test_id,
            'user_id' => auth()->id(),
            'radiologist_profile_id' => $request->radiologist_profile_id,
            'findings' => $request->findings,
            'is_rejected' => false,
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ];

        $result = RadiologyResult::updateOrCreate(
            ['radiology_request_id' => $radiologyRequest->id],
            $data
        );

        // Create earning record for radiologist
        $radiologist = \App\Models\RadiologistProfile::findOrFail($request->radiologist_profile_id);
        
        // Get the category-specific rate or fall back to default rate
        $test = $radiologyRequest->test;
        $categoryId = $test->radiology_category_id;
        $ratePerReport = $radiologist->getRateForCategory($categoryId);
        
        if (!$ratePerReport) {
            return back()->with('error', 'Radiologist profile does not have a rate set for this imaging category. Please update the radiologist profile.');
        }
        
        $earning = \App\Models\RadiologistEarning::updateOrCreate(
            ['radiology_result_id' => $result->id],
            [
                'radiologist_profile_id' => $radiologist->id,
                'amount' => $ratePerReport,
                'status' => 'pending',
            ]
        );

        \Log::info('Radiologist earning created', [
            'earning_id' => $earning->id,
            'radiologist_id' => $radiologist->id,
            'amount' => $ratePerReport,
            'result_id' => $result->id,
            'category_id' => $categoryId,
        ]);

        $radiologyRequest->update([
            'status' => 'Completed',
            'findings' => $request->findings
        ]);

        return redirect()->route('app.radiology-requests.index')->with('success', 'Radiology findings saved successfully.');
    }

    public function print(RadiologyRequest $radiologyRequest, SystemSettings $settings)
    {
        $radiologyRequest->load(['patient.user', 'test']);
        
        $result = RadiologyResult::where('radiology_request_id', $radiologyRequest->id)
            ->with(['approvedBy', 'user'])
            ->first();

        if (!$result) {
            return back()->with('error', 'Result not found.');
        }

        if (!$result->is_approved) {
             return back()->with('error', 'Result must be approved before printing.');
        }

        return view('radiology-requests.print', compact('radiologyRequest', 'result', 'settings'));
    }

    public function approve(RadiologyRequest $radiologyRequest)
    {
        $result = RadiologyResult::where('radiology_request_id', $radiologyRequest->id)->first();

        if ($result) {
            $result->update([
                'is_approved' => true,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            
            return back()->with('success', 'Radiology result approved successfully.');
        }

        return back()->with('error', 'No result found to approve.');
    }

    public function reject(Request $request, RadiologyRequest $radiologyRequest)
    {
        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:2000',
        ]);

        $result = RadiologyResult::where('radiology_request_id', $radiologyRequest->id)->first();

        if (!$result) {
            return back()->with('error', 'No result found to reject.');
        }

        if ($result->is_rejected) {
            return back()->with('error', 'This result has already been rejected.');
        }

        $result->update([
            'is_approved' => false,
            'approved_by' => null,
            'approved_at' => null,
            'is_rejected' => true,
            'rejected_by' => auth()->id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        // Void the pending earning for the rejected report
        \App\Models\RadiologistEarning::where('radiology_result_id', $result->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        // Send the request back to the awaiting-result queue
        $radiologyRequest->update(['status' => 'pending']);

        return back()->with('success', 'Result rejected. The request has been returned for re-reporting.');
    }

    public function weasisManifest(RadiologyRequest $radiologyRequest)
    {
        $result = $radiologyRequest->result;
        if (!$result || !$result->image) {
            abort(404, 'No images found for this request.');
        }

        $basePath = $result->image;
        $fullPath = storage_path('app/public/' . $basePath);
        
        $files = [];
        if (!is_dir($fullPath)) {
            // Single file
            $files[] = [
                'name' => basename($basePath),
                'url' => asset('storage/' . $basePath)
            ];
        } else {
            // Directory - scan for files
            $allFiles = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($fullPath));
            foreach ($allFiles as $file) {
                if ($file->isFile() && $file->getFilename() !== '.DS_Store') {
                    $relative = str_replace($fullPath . DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $files[] = [
                        'name' => str_replace(DIRECTORY_SEPARATOR, '/', $relative),
                        'url' => asset('storage/' . $basePath . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relative))
                    ];
                }
            }
        }

        return response()->view('radiology-requests.weasis-xml', [
            'radiologyRequest' => $radiologyRequest,
            'files' => $files
        ])->header('Content-Type', 'application/xml');
    }
}
