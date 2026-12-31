@extends('layouts.app')
@section('title', 'Online Consultations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Online Consultations</h4>
    @can('create-online-consultations')
    <a href="{{ route('app.online-consultations.create') }}" class="btn btn-primary">
        <i class="ti tabler-plus me-2"></i>New Consultation
    </a>
    @endcan
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Consultation Requests</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Subject</th>
                    <th>Type</th>
                    <th>Scheduled</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($consultations as $c)
                <tr>
                    <td>{{ $c->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $c->patient?->user?->firstname }} {{ $c->patient?->user?->lastname }}</div>
                        <small class="text-muted">{{ $c->patient?->hospital_no }}</small>
                    </td>
                    <td>{{ $c->doctor?->firstname }} {{ $c->doctor?->lastname ?? '—' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($c->subject, 35) }}</td>
                    <td>
                        @if($c->consultation_type === 'instant')
                            <span class="badge bg-label-warning">Instant</span>
                        @else
                            <span class="badge bg-label-primary">Scheduled</span>
                        @endif
                    </td>
                    <td>{{ $c->scheduled_at ? $c->scheduled_at->format('d M Y, h:i A') : '—' }}</td>
                    <td><span class="badge {{ $c->status_badge }} text-capitalize">{{ $c->status }}</span></td>
                    <td>
                        <a href="/app/online-consultations/{{ $c->id }}" class="btn btn-sm btn-outline-primary">
                            <i class="ti tabler-eye me-1"></i> View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">No consultation requests.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $consultations->links() }}</div>
</div>
@endsection
