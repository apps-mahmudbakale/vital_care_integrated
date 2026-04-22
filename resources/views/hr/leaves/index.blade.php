@extends('layouts.app')
@section('title', 'Leave Requests')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">All Leave Requests</h4>
        <a href="{{ route('app.hr.leaves.pending') }}" class="btn btn-label-warning">
            <i class="ti tabler-clock me-1"></i> Pending Approvals
        </a>
    </div>

    {{-- Filters --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        @foreach(['pending','approved','rejected','cancelled'] as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        @foreach(['annual','sick','maternity','paternity','unpaid','other'] as $t)
                        <option value="{{ $t }}" {{ request('type') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('app.hr.leaves.index') }}" class="btn btn-label-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover border-top mb-0">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Days</th>
                        <th>Status</th>
                        <th>Reviewed By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaves as $leave)
                    <tr>
                        <td>
                            <span class="fw-medium">{{ $leave->staff->user->FullName() }}</span>
                            <div class="small text-muted">{{ $leave->staff->job_title }}</div>
                        </td>
                        <td><span class="badge bg-label-info">{{ ucfirst($leave->type) }}</span></td>
                        <td>{{ $leave->start_date->format('d M Y') }}</td>
                        <td>{{ $leave->end_date->format('d M Y') }}</td>
                        <td>{{ $leave->days }}</td>
                        <td><span class="badge bg-label-{{ $leave->status_color }}">{{ ucfirst($leave->status) }}</span></td>
                        <td>{{ $leave->reviewer?->user->FullName() ?? '—' }}</td>
                        <td>
                            @if($leave->status === 'pending')
                            <button class="btn btn-sm btn-label-primary" data-bs-toggle="modal" data-bs-target="#reviewModal{{ $leave->id }}">
                                Review
                            </button>
                            @else
                            <span class="text-muted small">{{ $leave->review_note ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>

                    {{-- Review Modal --}}
                    @if($leave->status === 'pending')
                    <div class="modal fade" id="reviewModal{{ $leave->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Review Leave Request</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p><strong>Staff:</strong> {{ $leave->staff->user->FullName() }}</p>
                                    <p><strong>Type:</strong> {{ ucfirst($leave->type) }} &nbsp; <strong>Days:</strong> {{ $leave->days }}</p>
                                    <p><strong>Period:</strong> {{ $leave->start_date->format('d M Y') }} — {{ $leave->end_date->format('d M Y') }}</p>
                                    @if($leave->reason)
                                    <p><strong>Reason:</strong> {{ $leave->reason }}</p>
                                    @endif
                                    <form action="{{ route('app.hr.leaves.review', $leave) }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label">Note (optional)</label>
                                            <textarea name="review_note" class="form-control" rows="2"></textarea>
                                        </div>
                                        <div class="d-flex gap-2 justify-content-end">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="action" value="rejected" class="btn btn-danger">Reject</button>
                                            <button type="submit" name="action" value="approved" class="btn btn-success">Approve</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $leaves->links() }}</div>
    </div>
</div>
@endsection
