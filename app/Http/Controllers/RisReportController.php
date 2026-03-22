<?php

namespace App\Http\Controllers;

use App\Models\RisOrder;
use App\Models\RisReport;
use Illuminate\Http\Request;

class RisReportController extends Controller
{
    /**
     * Show the form for creating a new RIS report (findings form).
     */
    public function create(RisOrder $risOrder)
    {
        // Ensure order has an assigned radiologist
        abort_if(
            !$risOrder->radiologistProfile,
            403,
            'A radiologist must be assigned before findings can be submitted.'
        );

        return view('ris.reports.create', compact('risOrder'));
    }

    /**
     * Store a newly created RIS report in storage.
     * 
     * Validates non-empty findings, creates RisReport, transitions order to Reported,
     * and creates RadiologistEarning using category rate.
     * 
     * RBAC: active RadiologistProfile or admin
     */
    public function store(Request $request, RisOrder $risOrder)
    {
        // RBAC: Only active radiologist or admin
        abort_unless(
            auth()->user()->hasRole('admin') || 
            \App\Models\RadiologistProfile::where('user_id', auth()->id())
                ->where('is_active', true)
                ->exists(),
            403,
            'You do not have permission to submit findings.'
        );

        // Ensure order has an assigned radiologist
        abort_if(
            !$risOrder->radiologistProfile,
            403,
            'A radiologist must be assigned before findings can be submitted.'
        );

        $validated = $request->validate([
            'findings' => 'required|string|min:1',
        ]);

        // Reject whitespace-only findings
        if (trim($validated['findings']) === '') {
            return back()->withErrors(['findings' => 'Findings cannot be empty or contain only whitespace.']);
        }

        // Get radiologist and category rate
        $radiologist = $risOrder->radiologistProfile;
        $test = $risOrder->test;
        $categoryId = $test->radiology_category_id;
        $ratePerReport = $radiologist->getRateForCategory($categoryId);

        if (!$ratePerReport) {
            return back()->withErrors(['findings' => 'No rate configured for this imaging category. Please contact an administrator.']);
        }

        // Create RIS Report
        $report = RisReport::create([
            'ris_order_id' => $risOrder->id,
            'radiologist_profile_id' => $radiologist->id,
            'patient_id' => $risOrder->patient_id,
            'submitted_by' => auth()->id(),
            'findings' => $validated['findings'],
            'is_approved' => false,
        ]);

        // Create RadiologistEarning
        \App\Models\RadiologistEarning::create([
            'radiologist_profile_id' => $radiologist->id,
            'ris_report_id' => $report->id,
            'amount' => $ratePerReport,
            'status' => 'pending',
        ]);

        // Update order status to Reported
        $risOrder->update(['status' => 'Reported']);

        return redirect()
            ->route('app.ris.orders.show', $risOrder)
            ->with('success', 'Findings submitted successfully.');
    }

    /**
     * Show the form for editing the specified RIS report.
     */
    public function edit(RisReport $risReport)
    {
        // Can only edit if not approved
        abort_if(
            $risReport->is_approved,
            403,
            'Cannot edit an approved report.'
        );

        // Only submitting radiologist or admin can edit
        abort_unless(
            auth()->id() === $risReport->submitted_by || auth()->user()->hasRole('admin'),
            403,
            'You do not have permission to edit this report.'
        );

        return view('ris.reports.edit', compact('risReport'));
    }

    /**
     * Update the specified RIS report in storage.
     */
    public function update(Request $request, RisReport $risReport)
    {
        // Can only edit if not approved
        abort_if(
            $risReport->is_approved,
            403,
            'Cannot edit an approved report.'
        );

        // Only submitting radiologist or admin can edit
        abort_unless(
            auth()->id() === $risReport->submitted_by || auth()->user()->hasRole('admin'),
            403,
            'You do not have permission to edit this report.'
        );

        $validated = $request->validate([
            'findings' => 'required|string|min:1',
        ]);

        // Reject whitespace-only findings
        if (trim($validated['findings']) === '') {
            return back()->withErrors(['findings' => 'Findings cannot be empty or contain only whitespace.']);
        }

        $risReport->update($validated);

        return redirect()
            ->route('app.ris.orders.show', $risReport->order)
            ->with('success', 'Report updated successfully.');
    }

    /**
     * Approve the specified RIS report.
     * 
     * RBAC: radiology-supervisor or admin
     */
    public function approve(Request $request, RisReport $risReport)
    {
        abort_unless(
            auth()->user()->hasRole(['radiology-supervisor', 'admin']),
            403,
            'You do not have permission to approve reports.'
        );

        $risReport->update([
            'is_approved' => true,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        // Update order status to Completed
        $risReport->order->update(['status' => 'Completed']);

        return redirect()
            ->route('app.ris.orders.show', $risReport->order)
            ->with('success', 'Report approved successfully.');
    }

    /**
     * Print the specified RIS report.
     * Only allowed for approved reports.
     */
    public function print(RisReport $risReport)
    {
        abort_if(
            !$risReport->is_approved,
            403,
            'Only approved reports can be printed.'
        );

        $risReport->load(['order.test.category', 'radiologistProfile.user', 'approvedBy']);

        return view('ris.reports.print', compact('risReport'));
    }
}
