@extends('layouts.patient')
@section('title', 'My Appointments')

@section('content')
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">My Appointments</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Type</th>
                    <th>Specialty</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($appointments as $appt)
                <tr>
                    <td>{{ $appt->start_at->format('d M Y, h:i A') }}</td>
                    <td>{{ $appt->appointmentType->name ?? '—' }}</td>
                    <td>{{ $appt->specialty->name ?? '—' }}</td>
                    <td>
                        @php
                            $badge = match($appt->status) {
                                'Scheduled' => 'bg-label-primary',
                                'Completed' => 'bg-label-success',
                                'Cancelled' => 'bg-label-danger',
                                default     => 'bg-label-secondary',
                            };
                        @endphp
                        <span class="badge {{ $badge }}">{{ $appt->status }}</span>
                    </td>
                    <td><small class="text-muted">{{ $appt->notes ?? '—' }}</small></td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">No appointments found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $appointments->links() }}</div>
</div>
@endsection
