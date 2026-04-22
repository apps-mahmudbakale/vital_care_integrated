@extends('layouts.app')
@section('title', 'Pending Leave Approvals')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <h4 class="mb-4">Pending Leave Approvals</h4>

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
                        <th>Reason</th>
                        <th>Submitted</th>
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
                        <td class="text-muted small">{{ $leave->reason ?? '—' }}</td>
                        <td class="text-muted small">{{ $leave->created_at->diffForHumans() }}</td>
                        <td>
                            <button class="btn btn-sm btn-label-primary" data-bs-toggle="modal" data-bs-target="#reviewModal{{ $leave->id }}">
                                Review
                            </button>
                        </td>
                    </tr>

                    {{-- Review Modal --}}
                    <div class="modal fade" id="reviewModal{{ $leave->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Review — {{ $leave->staff->user->FullName() }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-2 mb-3">
                                        <div class="col-6"><small class="text-muted d-block">Type</small><strong>{{ ucfirst($leave->type) }}</strong></div>
                                        <div class="col-6"><small class="text-muted d-block">Days</small><strong>{{ $leave->days }}</strong></div>
                                        <div class="col-6"><small class="text-muted d-block">From</small><strong>{{ $leave->start_date->format('d M Y') }}</strong></div>
                                        <div class="col-6"><small class="text-muted d-block">To</small><strong>{{ $leave->end_date->format('d M Y') }}</strong></div>
                                        @if($leave->reason)
                                        <div class="col-12"><small class="text-muted d-block">Reason</small><span>{{ $leave->reason }}</span></div>
                                        @endif
                                    </div>
                                    <form action="{{ route('app.hr.leaves.review', $leave) }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label">Note (optional)</label>
                                            <textarea name="review_note" class="form-control" rows="2" placeholder="Add a note..."></textarea>
                                        </div>
                                        <div class="d-flex gap-2 justify-content-end">
                                            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="action" value="rejected" class="btn btn-danger">
                                                <i class="ti tabler-x me-1"></i> Reject
                                            </button>
                                            <button type="submit" name="action" value="approved" class="btn btn-success">
                                                <i class="ti tabler-check me-1"></i> Approve
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No pending leave requests from your team.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $leaves->links() }}</div>
    </div>
</div>
@endsection
