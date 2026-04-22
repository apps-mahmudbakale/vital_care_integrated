<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\StaffProfile;
use Illuminate\Http\Request;

class LeaveRequestController extends Controller
{
    // HR admin: all leave requests
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['staff.user', 'reviewer.user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type,   fn($q) => $q->where('type', $request->type))
            ->latest();

        $leaves = $query->paginate(20)->withQueryString();
        return view('hr.leaves.index', compact('leaves'));
    }

    // Staff: my leave requests
    public function myLeaves()
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) return redirect()->route('app.dashboard')->with('error', 'No staff profile found.');

        $leaves = $staff->leaveRequests()->with('reviewer.user')->paginate(15);
        return view('hr.leaves.my-leaves', compact('leaves', 'staff'));
    }

    // Staff: submit a new request
    public function store(Request $request)
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) abort(403);

        $request->validate([
            'type'       => 'required|in:annual,sick,maternity,paternity,unpaid,other',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'reason'     => 'nullable|string|max:1000',
        ]);

        $start = \Carbon\Carbon::parse($request->start_date);
        $end   = \Carbon\Carbon::parse($request->end_date);
        $days  = $start->diffInWeekdays($end) + 1;

        LeaveRequest::create([
            'staff_profile_id' => $staff->id,
            'type'             => $request->type,
            'start_date'       => $request->start_date,
            'end_date'         => $request->end_date,
            'days'             => $days,
            'reason'           => $request->reason,
            'status'           => 'pending',
        ]);

        return back()->with('success', 'Leave request submitted successfully.');
    }

    // Staff: cancel own pending request
    public function cancel(LeaveRequest $leave)
    {
        $staff = auth()->user()->staffProfile;
        abort_if(!$staff || $leave->staff_profile_id !== $staff->id, 403);
        abort_if($leave->status !== 'pending', 403, 'Only pending requests can be cancelled.');

        $leave->update(['status' => 'cancelled']);
        return back()->with('success', 'Leave request cancelled.');
    }

    // Line manager: pending requests from subordinates
    public function pendingForManager()
    {
        $staff = auth()->user()->staffProfile;
        if (!$staff) return redirect()->route('app.dashboard')->with('error', 'No staff profile found.');

        $subordinateIds = $staff->subordinates()->pluck('id');
        $leaves = LeaveRequest::with(['staff.user'])
            ->whereIn('staff_profile_id', $subordinateIds)
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('hr.leaves.pending', compact('leaves', 'staff'));
    }

    // Line manager / HR admin: approve or reject
    public function review(Request $request, LeaveRequest $leave)
    {
        $staff = auth()->user()->staffProfile;
        abort_if(!$staff, 403);

        $request->validate([
            'action'      => 'required|in:approved,rejected',
            'review_note' => 'nullable|string|max:500',
        ]);

        // Must be line manager of the requester OR have read-users permission (HR admin)
        $isManager = $leave->staff->line_manager_id === $staff->id;
        $isHrAdmin = auth()->user()->can('read-users');
        abort_if(!$isManager && !$isHrAdmin, 403, 'Not authorised to review this request.');

        $leave->update([
            'status'      => $request->action,
            'reviewed_by' => $staff->id,
            'review_note' => $request->review_note,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Leave request ' . $request->action . '.');
    }
}
