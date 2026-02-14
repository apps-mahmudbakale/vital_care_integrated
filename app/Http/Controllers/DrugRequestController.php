<?php

namespace App\Http\Controllers;

use App\Models\DrugRequest;
use Illuminate\Http\Request;

class DrugRequestController extends Controller
{
    public function index()
    {
        $drugRequests = DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->latest()
            ->paginate(20);
            
        return view('drug-requests.index', compact('drugRequests'));
    }

    public function create($patient)
    {
        $patient = \App\Models\Patient::findOrFail($patient);
        return view('drug-requests.create', compact('patient'));
    }

    public function store(Request $request)
    {
        // This is handled by the Livewire component
        return redirect()->back();
    }

    public function show(DrugRequest $drugRequest)
    {
        $drugRequest->load(['patient.user', 'drug', 'generic', 'user', 'store']);
        
        if (request()->ajax()) {
            return view('drug-requests.show-modal', compact('drugRequest'));
        }
        
        return view('drug-requests.show', compact('drugRequest'));
    }

    public function edit(DrugRequest $drugRequest)
    {
        if (request()->ajax()) {
            return view('drug-requests.edit-modal', compact('drugRequest'));
        }
        
        return view('drug-requests.edit', compact('drugRequest'));
    }

    public function update(Request $request, DrugRequest $drugRequest)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'dosage' => 'required|string',
            'frequency' => 'required|string',
            'duration' => 'required|integer|min:1',
            'duration_unit' => 'required|in:days,weeks,months',
            'status' => 'required|in:pending,dispensed,cancelled',
        ]);

        $drugRequest->update($request->only([
            'quantity', 'dosage', 'frequency', 'duration', 
            'duration_unit', 'notes', 'status'
        ]));

        return redirect()->back()->with('success', 'Drug request updated successfully.');
    }

    public function destroy(DrugRequest $drugRequest)
    {
        $drugRequest->delete();
        
        return redirect()->back()->with('drug_request_deleted', true);
    }
}
