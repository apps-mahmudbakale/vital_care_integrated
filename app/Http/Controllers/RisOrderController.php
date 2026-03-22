<?php

namespace App\Http\Controllers;

use App\Models\RisOrder;
use App\Models\RadiologyTest;
use App\Models\RadiologyCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RisOrderController extends Controller
{
    /**
     * Display the RIS orders worklist view.
     * Renders the view that hosts the Livewire RisWorklist component.
     */
    public function index()
    {
        return view('ris.orders.index');
    }

    /**
     * Show the form for creating a new RIS order.
     */
    public function create()
    {
        // Get all radiology tests grouped by category
        $categories = RadiologyCategory::with('tests')->orderBy('name')->get();
        
        return view('ris.orders.create', compact('categories'));
    }

    /**
     * Store a newly created RIS order in storage.
     * 
     * Validates subject demographics, radiology_test_id, priority, and optional fields.
     * Enforces RBAC: only radiology-receptionist, radiologist, or admin can create orders.
     * 
     * Requirements: 2.1, 2.3, 2.4, 2.5, 2.6, 11.1
     */
    public function store(Request $request)
    {
        // RBAC: Only radiology-receptionist, radiologist, or admin can create orders
        abort_unless(
            auth()->user()->hasRole(['radiology-receptionist', 'radiologist', 'admin']),
            403,
            'You do not have permission to create RIS orders.'
        );

        // Validate input
        $validated = $request->validate([
            'subject_name' => 'required|string|max:255',
            'subject_dob' => 'nullable|date',
            'subject_sex' => 'nullable|string|max:10',
            'subject_phone' => 'nullable|string|max:20',
            'radiology_test_id' => 'required|exists:radiology_tests,id',
            'priority' => 'required|in:Routine,Urgent,STAT',
            'referring_clinician' => 'nullable|string|max:255',
            'referring_facility' => 'nullable|string|max:255',
            'clinical_indication' => 'nullable|string',
        ]);

        // Add branch_id and created_by
        $validated['branch_id'] = session('active_branch_id');
        $validated['created_by'] = auth()->id();
        $validated['status'] = 'Pending'; // New orders always start as Pending

        // Create the RIS order
        $risOrder = RisOrder::create($validated);

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', "RIS Order {$risOrder->order_ref} created successfully.");
    }

    /**
     * Display the specified RIS order.
     */
    public function show(RisOrder $risOrder)
    {
        $risOrder->load(['test.category', 'radiologistProfile.user', 'patient.user', 'createdBy', 'report']);
        
        return view('ris.orders.show', compact('risOrder'));
    }

    /**
     * Show the form for editing the specified RIS order.
     */
    public function edit(RisOrder $risOrder)
    {
        $categories = RadiologyCategory::with('tests')->orderBy('name')->get();
        $risOrder->load(['test']);
        
        return view('ris.orders.edit', compact('risOrder', 'categories'));
    }

    /**
     * Update the specified RIS order in storage.
     */
    public function update(Request $request, RisOrder $risOrder)
    {
        // Can only edit if order is still pre-report (Pending or Assigned)
        abort_if(
            in_array($risOrder->status, ['Reported', 'Completed']),
            403,
            'Cannot edit an order that has already been reported.'
        );

        $validated = $request->validate([
            'subject_name' => 'required|string|max:255',
            'subject_dob' => 'nullable|date',
            'subject_sex' => 'nullable|string|max:10',
            'subject_phone' => 'nullable|string|max:20',
            'radiology_test_id' => 'required|exists:radiology_tests,id',
            'priority' => 'required|in:Routine,Urgent,STAT',
            'referring_clinician' => 'nullable|string|max:255',
            'referring_facility' => 'nullable|string|max:255',
            'clinical_indication' => 'nullable|string',
        ]);

        $risOrder->update($validated);

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', 'RIS Order updated successfully.');
    }

    /**
     * Assign a radiologist to the specified RIS order.
     * Transitions status from Pending to Assigned.
     * 
     * RBAC: radiology-supervisor or admin
     */
    public function assign(Request $request, RisOrder $risOrder)
    {
        abort_unless(
            auth()->user()->hasRole(['radiology-supervisor', 'admin']),
            403,
            'You do not have permission to assign radiologists.'
        );

        $validated = $request->validate([
            'radiologist_profile_id' => 'required|exists:radiologist_profiles,id',
        ]);

        $risOrder->update([
            'radiologist_profile_id' => $validated['radiologist_profile_id'],
            'status' => 'Assigned',
        ]);

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', 'Radiologist assigned successfully.');
    }

    /**
     * Link a registered patient to the RIS order.
     * 
     * RBAC: radiology-supervisor, receptionist, or admin
     * Re-linkage requires radiology-supervisor or admin
     */
    public function linkPatient(Request $request, RisOrder $risOrder)
    {
        abort_unless(
            auth()->user()->hasRole(['radiology-supervisor', 'receptionist', 'admin']),
            403,
            'You do not have permission to link patients.'
        );

        // If already linked, require supervisor role for re-linkage
        if ($risOrder->patient_id) {
            abort_unless(
                auth()->user()->hasRole(['radiology-supervisor', 'admin']),
                403,
                'You do not have permission to re-link patients.'
            );
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $risOrder->update(['patient_id' => $validated['patient_id']]);

        // Also update the associated report if it exists
        if ($risOrder->report) {
            $risOrder->report->update(['patient_id' => $validated['patient_id']]);
        }

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', 'Patient linked successfully.');
    }

    /**
     * Show the form for adding a Study Instance UID.
     */
    public function addStudyUid(RisOrder $risOrder)
    {
        if (request()->ajax()) {
            return view('ris.orders.add-study-uid-modal', compact('risOrder'));
        }
        
        return view('ris.orders.add-study-uid', compact('risOrder'));
    }

    /**
     * Store the Study Instance UID for the RIS order.
     * Enforces uniqueness of study_instance_uid.
     */
    public function storeStudyUid(Request $request, RisOrder $risOrder)
    {
        $validated = $request->validate([
            'study_instance_uid' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ris_orders', 'study_instance_uid')->ignore($risOrder->id),
            ],
        ]);

        $risOrder->update($validated);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Study Instance UID added successfully.',
            ]);
        }

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', 'Study Instance UID added successfully.');
    }

    /**
     * Redirect to the DICOM viewer for the specified RIS order.
     * Returns 404 if no Study Instance UID is set.
     */
    public function viewer(RisOrder $risOrder)
    {
        abort_if(
            !$risOrder->hasStudyUid(),
            404,
            'No DICOM study is associated with this order.'
        );

        // Redirect to the DICOM viewer
        // This would typically use the RadiologyViewerController logic
        return redirect()->route('app.radiology-requests.viewer', [
            'radiologyRequest' => $risOrder->id,
        ]);
    }
}
