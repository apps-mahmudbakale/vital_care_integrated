<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Dialysis Sessions</h4>
        @can('create-dialysis')
        <button class="btn btn-primary" wire:click="openNewForm">
            <i class="ti tabler-plus me-1"></i> Schedule Session
        </button>
        @endcan
    </div>

    @if($showNewForm)
    @if($dialysisList->isEmpty())
    <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
        <i class="ti tabler-alert-triangle"></i>
        <span>No dialysis types configured yet. <a href="{{ route('app.settings.dialysis') }}" class="alert-link">Add types in Settings → Dialysis</a> before scheduling sessions.</span>
    </div>
    @endif
    <div class="card mb-4 border-primary">
        <div class="card-header bg-label-primary">
            <h6 class="mb-0">Schedule New Dialysis Session</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Patient <span class="text-danger">*</span></label>
                    <select wire:model="newPatientId" class="form-select @error('newPatientId') is-invalid @enderror">
                        <option value="">-- Select Patient --</option>
                        @foreach($patients as $p)
                        <option value="{{ $p->id }}">{{ $p->user->FullName() }} ({{ $p->hospital_no }})</option>
                        @endforeach
                    </select>
                    @error('newPatientId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Dialysis Type <span class="text-danger">*</span></label>
                    <select wire:model="newDialysisId" class="form-select @error('newDialysisId') is-invalid @enderror">
                        <option value="">-- Select Type --</option>
                        @forelse($dialysisList as $d)
                        <option value="{{ $d->id }}">{{ $d->name }} (₦{{ number_format($d->price, 2) }})</option>
                        @empty
                        <option value="" disabled>No types found — add in Settings → Dialysis</option>
                        @endforelse
                    </select>
                    @error('newDialysisId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Scheduled Date & Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" wire:model="newScheduledAt"
                        class="form-control @error('newScheduledAt') is-invalid @enderror">
                    @error('newScheduledAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label">Schedule</label>
                    <select wire:model="newSchedule" class="form-select">
                        @foreach(\App\Models\DialysisSession::SCHEDULES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-10">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" wire:model="newDiabetic" id="newDiabetic">
                        <label class="form-check-label" for="newDiabetic">Diabetic patient</label>
                    </div>
                </div>
                <div class="col-md-12">
                    <label class="form-label">Notes</label>
                    <textarea wire:model="newNotes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>
                <div class="col-md-12 d-flex gap-2">
                    <button class="btn btn-primary" wire:click="submitNewSession" wire:loading.attr="disabled">
                        <i class="ti tabler-check me-1"></i> Schedule Session
                    </button>
                    <button class="btn btn-label-secondary" wire:click="$set('showNewForm', false)">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabs --}}
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <ul class="nav nav-tabs">
                @foreach(\App\Models\DialysisSession::STATUSES as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}"
                        wire:click="$set('status', '{{ $key }}')" href="javascript:void(0)">
                        {{ $label }}
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="card-body pb-0">
            <div class="row g-3 align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label">Filter by Patient</label>
                    <select wire:model="patientId" class="form-select">
                        <option value="">All patients</option>
                        @foreach($patients as $p)
                        <option value="{{ $p->id }}">{{ $p->user->FullName() }} ({{ $p->hospital_no }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Sessions Table --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Session No</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Schedule</th>
                        <th>Station</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                    <tr>
                        <td><span class="fw-semibold">{{ $session->session_no }}</span></td>
                        <td>
                            <div class="fw-semibold">{{ $session->patient?->user?->FullName() ?? '—' }}</div>
                            <small class="text-muted">{{ $session->patient?->hospital_no }}</small>
                        </td>
                        <td>{{ $session->dialysis->name }}</td>
                        <td>
                            <div>{{ $session->schedule_label }}</div>
                            <small class="text-muted">{{ $session->scheduled_at?->format('d M Y H:i') }}</small>
                        </td>
                        <td>{{ $session->station?->name ?? '—' }}</td>
                        <td>₦{{ number_format($session->amount_billed ?? 0, 2) }}</td>
                        <td>
                            <span class="badge {{ $session->status_badge }}">{{ $session->status_label }}</span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-icon btn-label-secondary dropdown-toggle hide-arrow"
                                    data-bs-toggle="dropdown">
                                    <i class="ti tabler-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('app.dialysis.show', $session->id) }}">
                                            <i class="ti tabler-eye me-2"></i> View Profile
                                        </a>
                                    </li>
                                    @can('update-dialysis')
                                    @if($session->canTransitionTo(\App\Models\DialysisSession::STATUS_IN_PROGRESS))
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            wire:click="startSession({{ $session->id }})">
                                            <i class="ti tabler-player-play me-2"></i> Start Session
                                        </a>
                                    </li>
                                    @endif
                                    @if($session->canTransitionTo(\App\Models\DialysisSession::STATUS_CANCELLED))
                                    <li>
                                        <a class="dropdown-item text-danger" href="javascript:void(0)"
                                            wire:click="cancelSession({{ $session->id }})">
                                            <i class="ti tabler-x me-2"></i> Cancel
                                        </a>
                                    </li>
                                    @endif
                                    @endcan
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="ti tabler-droplet-off fs-2 d-block mb-2"></i>
                            No {{ str_replace('_', ' ', $status) }} sessions found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
        <div class="card-footer">
            {{ $sessions->links() }}
        </div>
        @endif
    </div>
</div>
