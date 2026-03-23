@extends('layouts.patient')
@section('title', 'My Consultations')

@push('css')
<link rel="stylesheet" href="{{ asset('assets/vendor/css/pages/app-academy.css') }}">
<style>
.consultation-card { transition: box-shadow .25s, transform .25s; border: none; }
.consultation-card:hover { box-shadow: 0 6px 24px rgba(105,108,255,.18) !important; transform: translateY(-3px); }

.consult-banner {
    background: linear-gradient(135deg, #696cff 0%, #9155fd 100%);
    border-radius: .75rem;
    overflow: hidden;
    position: relative;
    min-height: 160px;
}
.consult-banner .banner-text { position: relative; z-index: 2; }
.consult-banner .banner-img {
    position: absolute; bottom: 0; right: 0;
    height: 160px; opacity: .9;
    pointer-events: none;
}

.stat-card { border: none; border-radius: .75rem; }
.stat-card .stat-icon {
    width: 48px; height: 48px; border-radius: .5rem;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; flex-shrink: 0;
}

.doctor-chip {
    display: inline-flex; align-items: center; gap: .4rem;
    background: var(--bs-body-bg); border: 1px solid var(--bs-border-color);
    border-radius: 2rem; padding: .2rem .65rem .2rem .3rem;
    font-size: .78rem;
}
.doctor-chip img { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; }

.type-badge {
    display: inline-flex; align-items: center; gap: .3rem;
    font-size: .72rem; font-weight: 600; letter-spacing: .4px;
    padding: .25rem .65rem; border-radius: 2rem;
}

.status-timeline {
    display: flex; align-items: center; gap: 0;
    margin-top: .5rem;
}
.status-step {
    display: flex; flex-direction: column; align-items: center;
    flex: 1; position: relative;
}
.status-step::after {
    content: ''; position: absolute; top: 10px; left: 50%;
    width: 100%; height: 2px; background: var(--bs-border-color); z-index: 0;
}
.status-step:last-child::after { display: none; }
.status-dot {
    width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--bs-border-color);
    background: var(--bs-body-bg); z-index: 1; display: flex; align-items: center;
    justify-content: center; font-size: .55rem;
}
.status-dot.done { background: #696cff; border-color: #696cff; color: #fff; }
.status-dot.active { background: #fff; border-color: #696cff; box-shadow: 0 0 0 3px rgba(105,108,255,.25); }
.status-label { font-size: .65rem; color: var(--bs-secondary-color); margin-top: .3rem; white-space: nowrap; }

.empty-illustration { max-width: 200px; opacity: .7; }

.filter-pills .btn { border-radius: 2rem; font-size: .82rem; padding: .3rem .9rem; }

.join-btn {
    background: linear-gradient(135deg, #28c76f, #20a85a);
    border: none; color: #fff; border-radius: .5rem;
    padding: .45rem 1rem; font-size: .82rem; font-weight: 600;
    display: inline-flex; align-items: center; gap: .4rem;
    transition: opacity .2s;
}
.join-btn:hover { opacity: .88; color: #fff; }

.pulse { animation: pulse 1.5s infinite; }
@keyframes pulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(40,199,111,.4); }
    50%       { box-shadow: 0 0 0 6px rgba(40,199,111,0); }
}
</style>
@endpush

@section('content')
<div class="app-academy">

{{-- Banner --}}
<div class="consult-banner p-4 mb-4 d-flex align-items-center justify-content-between">
    <div class="banner-text">
        <h4 class="text-white mb-1 fw-bold">Online Consultations</h4>
        <p class="text-white opacity-75 mb-3" style="max-width:340px;">
            Connect with a doctor from anywhere. Instant or scheduled — your choice.
        </p>
        <a href="{{ route('patient.consultations.create') }}" class="btn btn-light fw-semibold shadow-sm">
            <i class="ti tabler-plus me-1"></i> Request Consultation
        </a>
    </div>
    <img src="{{ asset('assets/img/illustrations/girl-sitting-with-laptop.png') }}"
         class="banner-img d-none d-md-block" alt="">
</div>

{{-- Stats --}}
@php
    $allConsultations = \App\Models\OnlineConsultation::where('patient_id', auth()->user()->patient?->id);
    $counts = [
        'total'     => (clone $allConsultations)->count(),
        'pending'   => (clone $allConsultations)->where('status','pending')->count(),
        'active'    => (clone $allConsultations)->whereIn('status',['accepted','in_progress'])->count(),
        'completed' => (clone $allConsultations)->where('status','completed')->count(),
    ];
@endphp
<div class="row g-3 mb-4">
    @foreach([
        ['label'=>'Total Requests',  'key'=>'total',     'icon'=>'tabler-clipboard-list', 'color'=>'primary'],
        ['label'=>'Awaiting Reply',  'key'=>'pending',   'icon'=>'tabler-clock-hour-4',   'color'=>'warning'],
        ['label'=>'Active / Ready',  'key'=>'active',    'icon'=>'tabler-video',           'color'=>'info'],
        ['label'=>'Completed',       'key'=>'completed', 'icon'=>'tabler-circle-check',    'color'=>'success'],
    ] as $s)
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-none border h-100">
            <div class="card-body d-flex align-items-center gap-3 py-3">
                <div class="stat-icon bg-label-{{ $s['color'] }}">
                    <i class="ti {{ $s['icon'] }} text-{{ $s['color'] }}"></i>
                </div>
                <div>
                    <div class="fw-bold fs-4 lh-1 mb-1">{{ $counts[$s['key']] }}</div>
                    <div class="text-muted" style="font-size:.78rem;">{{ $s['label'] }}</div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- List --}}
<div class="row g-4">
    @forelse($consultations as $c)
    @php
        $avatarIndex = ($c->doctor_id % 15) + 1;
        $steps = ['pending','accepted','in_progress','completed'];
        $currentStep = array_search($c->status, $steps);
        if ($c->status === 'cancelled') $currentStep = -1;
    @endphp
    <div class="col-12 col-lg-6">
        <div class="card consultation-card shadow-sm h-100 {{ $c->status === 'completed' ? 'border-success border-opacity-25' : '' }}">
            <div class="card-body p-4">

                {{-- Top row: type badge + status --}}
                <div class="d-flex align-items-center justify-content-between mb-3">
                    @if($c->consultation_type === 'instant')
                        <span class="type-badge bg-label-warning text-warning">
                            <i class="ti tabler-bolt"></i> Instant
                        </span>
                    @else
                        <span class="type-badge bg-label-primary text-primary">
                            <i class="ti tabler-calendar-event"></i> Scheduled
                        </span>
                    @endif

                    @if($c->status === 'cancelled')
                        <span class="badge bg-label-danger">Cancelled</span>
                    @elseif($c->status === 'completed')
                        <span class="badge bg-label-success">Completed</span>
                    @elseif($c->status === 'in_progress')
                        <span class="badge bg-success pulse">● Live</span>
                    @elseif($c->status === 'accepted')
                        <span class="badge bg-label-info">Accepted</span>
                    @else
                        <span class="badge bg-label-warning">Pending</span>
                    @endif
                </div>

                {{-- Subject --}}
                <h6 class="fw-semibold mb-1">{{ $c->subject }}</h6>
                <p class="text-muted small mb-3" style="line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                    {{ $c->description }}
                </p>

                {{-- Doctor chip + date --}}
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="doctor-chip">
                        <img src="{{ asset('assets/img/avatars/'.$avatarIndex.'.png') }}" alt="">
                        Dr. {{ $c->doctor?->firstname }} {{ $c->doctor?->lastname ?? '—' }}
                    </div>
                    <span class="text-muted" style="font-size:.75rem;">
                        <i class="ti tabler-calendar me-1"></i>
                        {{ $c->scheduled_at ? $c->scheduled_at->format('d M Y, h:i A') : $c->created_at->format('d M Y') }}
                    </span>
                </div>

                {{-- Doctor notes --}}
                @if($c->doctor_notes)
                <div class="rounded p-2 mb-3" style="background:rgba(105,108,255,.07);border-left:3px solid #696cff;">
                    <div style="font-size:.72rem;color:#696cff;font-weight:600;margin-bottom:.2rem;">DOCTOR'S NOTE</div>
                    <div style="font-size:.8rem;">{{ $c->doctor_notes }}</div>
                </div>
                @endif

                {{-- Progress timeline (only if not cancelled) --}}
                @if($c->status !== 'cancelled')
                <div class="status-timeline mb-3">
                    @foreach(['Requested','Accepted','In Progress','Done'] as $i => $label)
                    <div class="status-step">
                        <div class="status-dot {{ ($currentStep > $i || ($currentStep === $i && $i === count($steps) - 1)) ? 'done' : ($currentStep === $i ? 'active' : '') }}">
                            @if($currentStep > $i || ($currentStep === $i && $i === count($steps) - 1))<i class="ti tabler-check" style="font-size:.6rem;"></i>@endif
                        </div>
                        <div class="status-label">{{ $label }}</div>
                    </div>
                    @endforeach
                </div>
                @endif

                {{-- Action --}}
                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                    <span class="text-muted" style="font-size:.75rem;">
                        <i class="ti tabler-clock me-1"></i>{{ $c->created_at->diffForHumans() }}
                    </span>
                    @if($c->isLive())
                        <a href="{{ route('patient.consultations.precall', $c->id) }}" class="join-btn">
                            <i class="ti tabler-video"></i> Join Now
                        </a>
                    @elseif($c->status === 'accepted' && $c->meeting_id)
                        <a href="{{ route('patient.consultations.precall', $c->id) }}" class="join-btn" style="background:linear-gradient(135deg,#696cff,#9155fd);">
                            <i class="ti tabler-video"></i> Join Now
                        </a>
                    @elseif($c->status === 'completed')
                        <a href="{{ route('patient.consultations.show', $c->id) }}"
                           class="btn btn-sm btn-outline-success fw-semibold">
                            <i class="ti tabler-eye me-1"></i>View Details
                            @if($c->recording_status === 'ready')
                                <span class="badge bg-success ms-1" style="font-size:.6rem;">REC</span>
                            @endif
                        </a>
                    @elseif($c->status === 'accepted')
                        <span class="badge bg-label-info py-2 px-3">
                            <i class="ti tabler-hourglass me-1"></i>Waiting for doctor to start
                        </span>
                    @elseif($c->status === 'pending')
                        <span class="badge bg-label-warning py-2 px-3">
                            <i class="ti tabler-send me-1"></i>Request sent
                        </span>
                    @endif
                </div>

            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="card shadow-none border">
            <div class="card-body text-center py-5">
                <img src="{{ asset('assets/img/illustrations/girl-sitting-with-laptop.png') }}"
                     class="empty-illustration mb-4" alt="">
                <h5 class="mb-2">No consultations yet</h5>
                <p class="text-muted mb-4">Request your first online consultation with a doctor.</p>
                <a href="{{ route('patient.consultations.create') }}" class="btn btn-primary px-4">
                    <i class="ti tabler-plus me-1"></i> Request Consultation
                </a>
            </div>
        </div>
    </div>
    @endforelse
</div>

@if($consultations->hasPages())
<div class="mt-4">{{ $consultations->links() }}</div>
@endif

</div>

@php
    $hasWaiting = $consultations->contains(fn($c) => in_array($c->status, ['pending', 'accepted']) && !$c->meeting_id);
@endphp
@if($hasWaiting)
@push('scripts')
<script>
    // Auto-refresh every 20s while waiting for doctor to accept/start
    setTimeout(() => window.location.reload(), 20000);
</script>
@endpush
@endif

@endsection
