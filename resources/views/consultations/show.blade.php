@extends('layouts.app')
@section('title', 'Consultation Request')

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ $consultation->subject }}</h5>
                <span class="badge {{ $consultation->status_badge }} text-capitalize fs-6">{{ $consultation->status }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Patient</small>
                        <strong>{{ $consultation->patient?->user?->firstname }} {{ $consultation->patient?->user?->lastname }}</strong>
                        <div class="text-muted small">{{ $consultation->patient?->hospital_no }}</div>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Doctor Requested</small>
                        <strong>{{ $consultation->doctor?->firstname }} {{ $consultation->doctor?->lastname ?? '—' }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Specialty</small>
                        <strong>{{ $consultation->specialty?->name ?? '—' }}</strong>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Type</small>
                        @if($consultation->consultation_type === 'instant')
                            <span class="badge bg-label-warning"><i class="ti tabler-bolt me-1"></i>Instant</span>
                        @else
                            <span class="badge bg-label-primary"><i class="ti tabler-calendar me-1"></i>Scheduled</span>
                        @endif
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Scheduled At</small>
                        <strong>{{ $consultation->scheduled_at ? $consultation->scheduled_at->format('d M Y, h:i A') : '—' }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Requested</small>
                        <strong>{{ $consultation->created_at->format('d M Y, h:i A') }}</strong>
                    </div>
                </div>
                @if($consultation->ended_at)
                <div class="row mb-3">
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Ended At</small>
                        <strong>{{ $consultation->ended_at->format('d M Y, h:i A') }}</strong>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted d-block">Duration</small>
                        @php
                            $mins = $consultation->created_at->diffInMinutes($consultation->ended_at);
                        @endphp
                        <strong>{{ $mins }} min{{ $mins !== 1 ? 's' : '' }}</strong>
                    </div>
                </div>
                @endif
                <div class="mb-3">
                    <small class="text-muted d-block">Description</small>
                    <p class="mb-0">{{ $consultation->description }}</p>
                </div>
                @if($consultation->doctor_notes)
                <div class="alert alert-info mb-0">
                    <strong>Doctor Notes:</strong><br>{{ $consultation->doctor_notes }}
                </div>
                @endif
            </div>
        </div>

        {{-- Meeting Room Card --}}
        @if($consultation->meeting_id)
        <div class="card border-success">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="mb-1 text-success"><i class="ti tabler-video me-1"></i> Meeting Room Ready</h6>
                    <small class="text-muted">Room ID: {{ $consultation->meeting_id }}</small>
                    @if($consultation->recording_status === 'ready' && $consultation->recording_url)
                    <div class="mt-1">
                        <a href="{{ $consultation->recording_url }}" target="_blank" class="badge bg-label-danger">
                            <i class="ti tabler-player-play me-1"></i>View Recording
                        </a>
                    </div>
                    @elseif($consultation->recording_status === 'recording' && $consultation->status !== 'completed')
                    <div class="mt-1"><span class="badge bg-danger">🔴 Recording in progress</span></div>
                    @elseif(in_array($consultation->recording_status, ['recording', 'stopped']) && $consultation->status === 'completed')
                    <div class="mt-1"><span class="badge bg-label-secondary"><i class="ti tabler-video me-1"></i>Recorded — processing</span></div>
                    @elseif($consultation->recording_status === 'failed')
                    <div class="mt-1"><span class="badge bg-label-warning"><i class="ti tabler-alert-triangle me-1"></i>Recording failed</span></div>
                    @endif
                </div>
                @if($consultation->status === 'accepted' || $consultation->status === 'in_progress')
                <a href="{{ route('app.online-consultations.precall', $consultation->id) }}" class="btn btn-success">
                    <i class="ti tabler-video me-1"></i>
                    {{ $consultation->status === 'in_progress' ? 'Rejoin Room' : 'Start Room' }}
                </a>
                @endif
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-4">
        {{-- Accept / Decline --}}
        @if($consultation->status === 'pending')
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Respond to Request</h6></div>
            <div class="card-body d-flex flex-column gap-2">
                <form action="/app/online-consultations/{{ $consultation->id }}/accept" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success w-100">
                        <i class="ti tabler-check me-1"></i> Accept & Create Room
                    </button>
                </form>
                <form action="/app/online-consultations/{{ $consultation->id }}/decline" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100">
                        <i class="ti tabler-x me-1"></i> Decline
                    </button>
                </form>
            </div>
        </div>
        @endif

        {{-- Notes & Status Update --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Update Notes</h6></div>
            <div class="card-body">
                <form action="/app/online-consultations/{{ $consultation->id }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="{{ $consultation->status }}">
                    <input type="hidden" name="assigned_to" value="{{ $consultation->assigned_to }}">

                    <div class="mb-3">
                        <label class="form-label">Doctor Notes</label>
                        <x-summernote-input id="doctor_notes" name="doctor_notes" value="{{ $consultation->doctor_notes }}" height="200" placeholder="Add notes visible to the patient..." />
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Notes</button>
                </form>
            </div>
        </div>

        {{-- Clinical Notes --}}
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Clinical Notes</h6></div>
            <div class="card-body">
                <livewire:clinical-notes :noteable="$consultation" :key="'cn-'.$consultation->id" />
            </div>
        </div>

        {{-- Documents --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">Documents</h6></div>
            <div class="card-body">
                <livewire:record-documents :attachable="$consultation" :key="'cd-'.$consultation->id" />
            </div>
        </div>
    </div>
</div>
@endsection
