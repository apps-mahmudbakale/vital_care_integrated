@extends('layouts.app')
@section('title', 'My Leave Requests')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible mb-4" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">My Leave Requests</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newLeaveModal">
            <i class="ti tabler-plus me-1"></i> New Request
        </button>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover border-top mb-0">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Review Note</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $leave)
                    <tr>
                        <td><span class="badge bg-label-info">{{ ucfirst($leave->type) }}</span></td>
                        <td>{{ $leave->start_date->format('d M Y') }}</td>
                        <td>{{ $leave->end_date->format('d M Y') }}</td>
                        <td>{{ $leave->days }}</td>
                        <td class="text-muted small">{{ $leave->reason ?? '—' }}</td>
                        <td><span class="badge bg-label-{{ $leave->status_color }}">{{ ucfirst($leave->status) }}</span></td>
                        <td class="text-muted small">{{ $leave->review_note ?? '—' }}</td>
                        <td>
                            @if($leave->status === 'pending')
                            <form action="{{ route('app.hr.leaves.cancel', $leave) }}" method="POST" onsubmit="return confirm('Cancel this request?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-label-danger">Cancel</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No leave requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $leaves->links() }}</div>
    </div>
</div>

{{-- New Leave Request Modal --}}
<div class="modal fade" id="newLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Leave Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('app.hr.leaves.store') }}" method="POST">
                @csrf
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            @foreach(['annual' => 'Annual Leave', 'sick' => 'Sick Leave', 'maternity' => 'Maternity Leave', 'paternity' => 'Paternity Leave', 'unpaid' => 'Unpaid Leave', 'other' => 'Other'] as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control" min="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" class="form-control" rows="3" placeholder="Optional..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
