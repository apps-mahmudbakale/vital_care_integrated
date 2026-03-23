@extends('layouts.patient')
@section('title', 'My Dashboard')

@push('css')
<style>
/* Hero banner */
.patient-hero {
    background: linear-gradient(135deg, #696cff 0%, #9155fd 100%);
    border-radius: 1rem;
    padding: 2rem 2rem 0;
    overflow: hidden;
    position: relative;
    min-height: 160px;
}
.patient-hero .hero-text { position: relative; z-index: 2; }
.patient-hero .hero-img {
    position: absolute; bottom: 0; right: 1.5rem;
    height: 155px; pointer-events: none;
}
.patient-hero .hospital-badge {
    display: inline-flex; align-items: center; gap: .4rem;
    background: rgba(255,255,255,.18); border-radius: 2rem;
    padding: .25rem .85rem; font-size: .78rem; color: #fff;
    margin-bottom: .75rem;
}

/* Stat cards */
.stat-card { border: none; border-radius: .85rem; transition: box-shadow .2s, transform .2s; }
.stat-card:hover { box-shadow: 0 6px 20px rgba(105,108,255,.15); transform: translateY(-2px); }
.stat-icon {
    width: 52px; height: 52px; border-radius: .75rem; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
}
.stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1; }
.stat-label { font-size: .78rem; color: var(--bs-secondary-color); margin-top: .2rem; }

/* Quick action cards */
.quick-action {
    border: 1.5px solid var(--bs-border-color);
    border-radius: .85rem; padding: 1.25rem;
    text-decoration: none; color: inherit;
    display: flex; align-items: center; gap: 1rem;
    transition: all .2s;
}
.quick-action:hover {
    border-color: #696cff;
    box-shadow: 0 4px 16px rgba(105,108,255,.15);
    color: inherit;
}
.quick-action .qa-icon {
    width: 44px; height: 44px; border-radius: .65rem; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
}

/* List items */
.portal-list-item {
    display: flex; align-items: center; gap: .85rem;
    padding: .85rem 1.25rem; border-bottom: 1px solid var(--bs-border-color);
    transition: background .15s; min-height: 60px;
}
.portal-list-item:last-child { border-bottom: none; }
.portal-list-item:hover { background: var(--bs-tertiary-bg); }
.item-icon {
    width: 38px; height: 38px; border-radius: .5rem; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1rem;
    line-height: 1;
}
.item-icon i {
    display: flex; align-items: center; justify-content: center;
    width: 100%; height: 100%; line-height: 1;
}

/* Section card */
.section-card { border: none; border-radius: .85rem; }
.section-card .card-header {
    background: transparent; border-bottom: 1px solid var(--bs-border-color);
    padding: 1rem 1.25rem; font-weight: 600;
}

/* Live badge pulse */
.pulse-dot { animation: pulse-anim 1.5s infinite; }
@keyframes pulse-anim {
    0%,100% { box-shadow: 0 0 0 0 rgba(40,199,111,.5); }
    50%      { box-shadow: 0 0 0 5px rgba(40,199,111,0); }
}
</style>
@endpush

@section('content')

{{-- Hero Banner --}}
<div class="patient-hero mb-4">
    <div class="hero-text pb-4">
        <div class="hospital-badge">
            <i class="ti tabler-id-badge"></i>
            {{ $patient->hospital_no }}
        </div>
        <h4 class="text-white fw-bold mb-1">
            Welcome back, {{ auth()->user()->firstname }}!
        </h4>
        <p class="text-white mb-3" style="opacity:.8;font-size:.9rem;">
            Here's a summary of your health activity.
        </p>
        <a href="{{ route('patient.consultations.create') }}" class="btn btn-light btn-sm fw-semibold shadow-sm">
            <i class="ti tabler-video me-1"></i> Request Consultation
        </a>
    </div>
    <img src="{{ asset('assets/img/illustrations/girl-sitting-with-laptop.png') }}"
         class="hero-img d-none d-md-block" alt="">
</div>

{{-- Stat Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-none border">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-label-primary">
                    <i class="ti tabler-calendar text-primary"></i>
                </div>
                <div>
                    <div class="stat-value">{{ $upcomingAppointments->count() }}</div>
                    <div class="stat-label">Upcoming Appointments</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-none border">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-label-danger">
                    <i class="ti tabler-receipt-2 text-danger"></i>
                </div>
                <div>
                    <div class="stat-value" style="font-size:1.2rem;">₦{{ number_format($pendingBills, 0) }}</div>
                    <div class="stat-label">Outstanding Bills</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-none border">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-label-info">
                    <i class="ti tabler-flask text-info"></i>
                </div>
                <div>
                    <div class="stat-value">{{ $labRequests->count() }}</div>
                    <div class="stat-label">Recent Lab Tests</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-none border">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-label-success">
                    <i class="ti tabler-video text-success"></i>
                </div>
                <div>
                    <div class="stat-value">{{ $consultations->count() }}</div>
                    <div class="stat-label">Consultations</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Quick Actions --}}
<div class="row g-3 mb-4">
    <div class="col-12">
        <p class="text-muted fw-semibold mb-2" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;">Quick Actions</p>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('patient.appointments') }}" class="quick-action">
            <div class="qa-icon bg-label-primary">
                <i class="ti tabler-calendar text-primary"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:.88rem;">Appointments</div>
                <div class="text-muted" style="font-size:.75rem;">View schedule</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('patient.lab-results') }}" class="quick-action">
            <div class="qa-icon bg-label-info">
                <i class="ti tabler-flask text-info"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:.88rem;">Lab Results</div>
                <div class="text-muted" style="font-size:.75rem;">View reports</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('patient.billing') }}" class="quick-action">
            <div class="qa-icon bg-label-danger">
                <i class="ti tabler-receipt-2 text-danger"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:.88rem;">My Bills</div>
                <div class="text-muted" style="font-size:.75rem;">View invoices</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="{{ route('patient.consultations') }}" class="quick-action">
            <div class="qa-icon bg-label-success">
                <i class="ti tabler-video text-success"></i>
            </div>
            <div>
                <div class="fw-semibold" style="font-size:.88rem;">Consultations</div>
                <div class="text-muted" style="font-size:.75rem;">Online visits</div>
            </div>
        </a>
    </div>
</div>

{{-- Appointments + Consultations --}}
<div class="row g-4">

    {{-- Upcoming Appointments --}}
    <div class="col-md-6">
        <div class="card section-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <i class="ti tabler-calendar text-primary"></i>
                    <span>Upcoming Appointments</span>
                </div>
                <a href="{{ route('patient.appointments') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                @forelse($upcomingAppointments as $appt)
                <div class="portal-list-item">
                    <div class="item-icon bg-label-primary">
                        <i class="ti tabler-calendar text-primary"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate" style="font-size:.88rem;">
                            {{ $appt->appointmentType->name ?? 'Appointment' }}
                        </div>
                        <div class="text-muted" style="font-size:.75rem;">
                            <i class="ti tabler-clock me-1"></i>
                            {{ $appt->start_at->format('d M Y, h:i A') }}
                        </div>
                    </div>
                    <span class="badge bg-label-success flex-shrink-0">{{ $appt->status }}</span>
                </div>
                @empty
                <div class="d-flex flex-column align-items-center justify-content-center py-5">
                    <i class="ti tabler-calendar-off text-muted mb-2" style="font-size:2rem;line-height:1;"></i>
                    <p class="text-muted mb-0" style="font-size:.85rem;">No upcoming appointments</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Consultations --}}
    <div class="col-md-6">
        <div class="card section-card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <i class="ti tabler-video text-success"></i>
                    <span>Online Consultations</span>
                </div>
                <a href="{{ route('patient.consultations.create') }}" class="btn btn-sm btn-primary">
                    <i class="ti tabler-plus me-1"></i>Request
                </a>
            </div>
            <div class="card-body p-0">
                @forelse($consultations as $c)
                <a href="{{ route('patient.consultations') }}" class="portal-list-item text-decoration-none text-body">
                    <div class="item-icon {{ $c->isLive() ? 'bg-success' : 'bg-label-info' }}">
                        <i class="ti tabler-video {{ $c->isLive() ? 'text-white' : 'text-info' }}"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate" style="font-size:.88rem;">{{ $c->subject }}</div>
                        <div class="text-muted" style="font-size:.75rem;">
                            @if($c->doctor)
                                <i class="ti tabler-stethoscope me-1"></i>Dr. {{ $c->doctor->firstname }} {{ $c->doctor->lastname }}
                            @else
                                <i class="ti tabler-clock me-1"></i>{{ $c->created_at->format('d M Y') }}
                            @endif
                        </div>
                    </div>
                    <div class="flex-shrink-0 text-end">
                        @if($c->isLive())
                            <span class="badge bg-success pulse-dot">● Live</span>
                        @else
                            <span class="badge {{ $c->status_badge }} text-capitalize">{{ $c->status }}</span>
                        @endif
                    </div>
                </a>
                @empty
                <div class="text-center py-5">
                    <i class="ti tabler-video-off text-muted d-block mb-2" style="font-size:2rem;"></i>
                    <p class="text-muted mb-2" style="font-size:.85rem;">No consultations yet</p>
                    <a href="{{ route('patient.consultations.create') }}" class="btn btn-sm btn-primary">
                        <i class="ti tabler-plus me-1"></i>Request Now
                    </a>
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

@endsection
