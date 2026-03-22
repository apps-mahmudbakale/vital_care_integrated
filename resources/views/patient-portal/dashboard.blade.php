@extends('layouts.patient')
@section('title', 'My Dashboard')

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h4 class="card-title text-white mb-1">Welcome, {{ auth()->user()->firstname }}!</h4>
                <p class="mb-0 opacity-75">Hospital No: {{ $patient->hospital_no }}</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar me-3 bg-label-primary rounded">
                        <i class="ti tabler-calendar icon-22px"></i>
                    </div>
                    <span class="text-muted">Upcoming Appointments</span>
                </div>
                <h4 class="mb-0">{{ $upcomingAppointments->count() }}</h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar me-3 bg-label-danger rounded">
                        <i class="ti tabler-receipt icon-22px"></i>
                    </div>
                    <span class="text-muted">Outstanding Bills</span>
                </div>
                <h4 class="mb-0">₦{{ number_format($pendingBills, 2) }}</h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar me-3 bg-label-info rounded">
                        <i class="ti tabler-flask icon-22px"></i>
                    </div>
                    <span class="text-muted">Recent Lab Tests</span>
                </div>
                <h4 class="mb-0">{{ $labRequests->count() }}</h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar me-3 bg-label-success rounded">
                        <i class="ti tabler-video icon-22px"></i>
                    </div>
                    <span class="text-muted">Consultations</span>
                </div>
                <h4 class="mb-0">{{ $consultations->count() }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Upcoming Appointments</h5>
                <a href="{{ route('patient.appointments') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                @forelse($upcomingAppointments as $appt)
                <div class="d-flex align-items-center px-4 py-3 border-bottom">
                    <div class="avatar me-3 bg-label-primary rounded">
                        <i class="ti tabler-calendar icon-22px"></i>
                    </div>
                    <div>
                        <div class="fw-semibold">{{ $appt->appointmentType->name ?? 'Appointment' }}</div>
                        <small class="text-muted">{{ $appt->start_at->format('d M Y, h:i A') }}</small>
                    </div>
                    <span class="badge bg-label-success ms-auto">{{ $appt->status }}</span>
                </div>
                @empty
                <div class="text-center text-muted py-4">No upcoming appointments.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Online Consultations</h5>
                <a href="{{ route('patient.consultations.create') }}" class="btn btn-sm btn-primary">
                    <i class="ti tabler-plus me-1"></i> Request
                </a>
            </div>
            <div class="card-body p-0">
                @forelse($consultations as $c)
                <div class="d-flex align-items-center px-4 py-3 border-bottom">
                    <div class="avatar me-3 bg-label-info rounded">
                        <i class="ti tabler-video icon-22px"></i>
                    </div>
                    <div>
                        <div class="fw-semibold">{{ $c->subject }}</div>
                        <small class="text-muted">{{ $c->created_at->format('d M Y') }}</small>
                    </div>
                    <span class="badge {{ $c->status_badge }} ms-auto text-capitalize">{{ $c->status }}</span>
                </div>
                @empty
                <div class="text-center text-muted py-4">No consultation requests yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
