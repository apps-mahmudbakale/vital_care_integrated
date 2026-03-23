@extends('layouts.patient')
@section('title', $consultation->subject)

@section('content')
@php
    $steps = ['pending','accepted','in_progress','completed'];
    $currentStep = array_search($consultation->status, $steps);
    if ($consultation->status === 'cancelled') $currentStep = -1;
    $avatarIndex = (($consultation->doctor_id ?? 1) % 15) + 1;
@endphp

<div class="row justify-content-center">
<div class="col-12 col-xl-9">

    {{-- Back --}}
    <div class="mb-3">
        <a href="{{ route('patient.consultations') }}" class="text-muted" style="font-size:.85rem;">
            <i class="ti tabler-arrow-left me-1"></i>Back to Consultations
        </a>
    </div>

    {{-- Header card --}}
    <div class="card mb-4" style="border-top: 4px solid
        @if($consultation->status === 'completed') #28c76f
        @elseif($consultation->status === 'cancelled') #ea5455
        @elseif($consultation->status === 'in_progress') #696cff
        @else #ff9f43 @endif;">
        <div class="card-body p-4">
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        @if($consultation->consultation_type === 'instant')
                            <span class="badge bg-label-warning"><i class="ti tabler-bolt me-1"></i>Instant</span>
                        @else
                            <span class="badge bg-label-primary"><i class="ti tabler-calendar me-1"></i>Scheduled</span>
                        @endif
                        @if($consultation->status === 'completed')
                            <span class="badge bg-success"><i class="ti tabler-circle-check me-1"></i>Completed</span>
                        @elseif($consultation->status === 'cancelled')
                            <span class="badge bg-danger">Cancelled</span>
                        @elseif($consultation->status === 'in_progress')
                            <span class="badge bg-primary">● Live</span>
                        @elseif($consultation->status === 'accepted')
                            <span class="badge bg-label-info">Accepted</span>
                        @else
                            <span class="badge bg-label-warning">Pending</span>
                        @endif
                    </div>
                    <h4 class="fw-bold mb-1">{{ $consultation->subject }}</h4>
                    <span class="text-muted" style="font-size:.82rem;">
                        <i class="ti tabler-clock me-1"></i>Requested {{ $consultation->created_at->format('d M Y, h:i A') }}
                    </span>
                </div>

                {{-- Join button if still active --}}
                @if(in_array($consultation->status, ['accepted','in_progress']) && $consultation->meeting_id)
                <a href="{{ route('patient.consultations.precall', $consultation->id) }}"
                   class="btn btn-success fw-semibold">
                    <i class="ti tabler-video me-1"></i>Join Room
                </a>
                @endif
            </div>

            {{-- Progress timeline --}}
            @if($consultation->status !== 'cancelled')
            <div class="mt-4" style="max-width:480px;">
                <div class="d-flex align-items-center">
                    @foreach(['Requested','Accepted','In Progress','Done'] as $i => $label)
                    <div class="d-flex flex-column align-items-center flex-fill">
                        <div style="
                            width:28px;height:28px;border-radius:50%;
                            display:flex;align-items:center;justify-content:center;
                            font-size:.65rem;font-weight:700;
                            background: {{ $currentStep > $i ? '#28c76f' : ($currentStep === $i ? ($i === count($steps) - 1 ? '#28c76f' : '#696cff') : 'var(--bs-border-color)') }};
                            color: {{ $currentStep >= $i ? '#fff' : 'var(--bs-secondary-color)' }};
                            border: 2px solid {{ $currentStep === $i ? ($i === count($steps) - 1 ? '#28c76f' : '#696cff') : 'transparent' }};
                            box-shadow: {{ $currentStep === $i ? ($i === count($steps) - 1 ? '0 0 0 4px rgba(40,199,111,.2)' : '0 0 0 4px rgba(105,108,255,.2)') : 'none' }};
                        ">
                            @if($currentStep > $i || ($currentStep === $i && $i === count($steps) - 1))
                                <i class="ti tabler-check" style="font-size:.7rem;"></i>
                            @else
                                {{ $i + 1 }}
                            @endif
                        </div>
                        <div style="font-size:.68rem;color:var(--bs-secondary-color);margin-top:.3rem;white-space:nowrap;">{{ $label }}</div>
                    </div>
                    @if($i < 3)
                    <div style="flex:1;height:2px;background:{{ $currentStep > $i ? '#28c76f' : 'var(--bs-border-color)' }};margin-bottom:1.2rem;"></div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    <div class="row g-4">

        {{-- Left column --}}
        <div class="col-md-7">

            {{-- Description --}}
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0"><i class="ti tabler-file-text me-2 text-primary"></i>Your Request</h6></div>
                <div class="card-body">
                    <p class="mb-0" style="line-height:1.7;">{{ $consultation->description }}</p>
                </div>
            </div>

            {{-- Doctor's Notes --}}
            @if($consultation->doctor_notes)
            <div class="card mb-4" style="border-left:4px solid #696cff;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:36px;height:36px;border-radius:.5rem;background:rgba(105,108,255,.12);
                                    display:flex;align-items:center;justify-content:center;">
                            <i class="ti tabler-notes text-primary"></i>
                        </div>
                        <div>
                            <div class="fw-semibold" style="font-size:.88rem;">Doctor's Notes</div>
                            <div class="text-muted" style="font-size:.75rem;">
                                Dr. {{ $consultation->doctor?->firstname }} {{ $consultation->doctor?->lastname }}
                            </div>
                        </div>
                    </div>
                    <p class="mb-0" style="line-height:1.7;">{{ $consultation->doctor_notes }}</p>
                </div>
            </div>
            @elseif($consultation->status === 'completed')
            <div class="card mb-4 border-dashed">
                <div class="card-body text-center py-4 text-muted">
                    <i class="ti tabler-notes-off" style="font-size:2rem;opacity:.4;"></i>
                    <p class="mb-0 mt-2" style="font-size:.85rem;">No doctor notes were added for this consultation.</p>
                </div>
            </div>
            @endif

            {{-- Recording --}}
            @if($consultation->recording_status || $consultation->recording_url)
            <div class="card">
                <div class="card-header"><h6 class="mb-0"><i class="ti tabler-video me-2 text-danger"></i>Recording</h6></div>
                <div class="card-body">
                    @if($consultation->recording_status === 'ready' && $consultation->recording_url)
                        <div class="d-flex align-items-center gap-3 p-3 rounded"
                             style="background:rgba(40,199,111,.08);border:1px solid rgba(40,199,111,.2);">
                            <div style="width:44px;height:44px;border-radius:.5rem;background:#28c76f;
                                        display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="ti tabler-player-play text-white" style="font-size:1.2rem;"></i>
                            </div>
                            <div class="flex-fill">
                                <div class="fw-semibold" style="font-size:.88rem;">Recording Available</div>
                                <div class="text-muted" style="font-size:.75rem;">Your consultation has been recorded.</div>
                            </div>
                            <a href="{{ $consultation->recording_url }}" target="_blank"
                               class="btn btn-success btn-sm">
                                <i class="ti tabler-download me-1"></i>Watch / Download
                            </a>
                        </div>
                    @elseif($consultation->recording_status === 'failed')
                        <div class="alert alert-warning mb-0">
                            <i class="ti tabler-alert-triangle me-2"></i>
                            Recording encountered an issue and could not be saved.
                        </div>
                    @else
                        <div class="d-flex align-items-center gap-2 text-muted" style="font-size:.85rem;">
                            <div class="spinner-border spinner-border-sm text-secondary"></div>
                            Recording is being processed — check back shortly.
                        </div>
                    @endif
                </div>
            </div>
            @endif

        </div>

        {{-- Right column --}}
        <div class="col-md-5">

            {{-- Doctor info --}}
            <div class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ asset('assets/img/avatars/'.$avatarIndex.'.png') }}"
                             style="width:52px;height:52px;border-radius:50%;object-fit:cover;" alt="">
                        <div>
                            <div class="fw-semibold">Dr. {{ $consultation->doctor?->firstname }} {{ $consultation->doctor?->lastname ?? '—' }}</div>
                            <div class="text-muted" style="font-size:.78rem;">{{ $consultation->specialty?->name ?? 'General' }}</div>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex flex-column gap-2" style="font-size:.82rem;">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Type</span>
                            <span class="fw-medium text-capitalize">{{ str_replace('_',' ',$consultation->consultation_type) }}</span>
                        </div>
                        @if($consultation->scheduled_at)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Scheduled</span>
                            <span class="fw-medium">{{ $consultation->scheduled_at->format('d M Y, h:i A') }}</span>
                        </div>
                        @endif
                        @if($consultation->ended_at)
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Ended</span>
                            <span class="fw-medium">{{ $consultation->ended_at->format('d M Y, h:i A') }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Duration</span>
                            @php $mins = $consultation->created_at->diffInMinutes($consultation->ended_at); @endphp
                            <span class="fw-medium">{{ $mins }} min{{ $mins !== 1 ? 's' : '' }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Summary box for completed --}}
            @if($consultation->status === 'completed')
            <div class="card" style="background:linear-gradient(135deg,rgba(40,199,111,.1),rgba(40,199,111,.05));border:1px solid rgba(40,199,111,.2);">
                <div class="card-body p-4 text-center">
                    <div style="width:56px;height:56px;border-radius:50%;background:#28c76f;
                                display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
                        <i class="ti tabler-circle-check text-white" style="font-size:1.6rem;"></i>
                    </div>
                    <h6 class="fw-bold mb-1">Consultation Complete</h6>
                    <p class="text-muted mb-0" style="font-size:.82rem;">
                        This consultation has been successfully completed.
                        @if($consultation->doctor_notes) Review the doctor's notes above. @endif
                    </p>
                </div>
            </div>
            @endif

        </div>
    </div>

</div>
</div>
@endsection
