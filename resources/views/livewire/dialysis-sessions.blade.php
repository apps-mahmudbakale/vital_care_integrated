<div>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">Dialysis Sessions</h4>
        <button class="btn btn-primary" wire:click="openNewForm">
            <i class="ti tabler-plus me-1"></i> Schedule Session
        </button>
    </div>

    {{-- New Session Inline Form --}}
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
                <div class="col-md-2 d-flex align-items-end">
                    <div class="w-100">
                        <button class="btn btn-primary w-100" wire:click="submitNewSession">
                            <i class="ti tabler-check me-1"></i> Schedule
                        </button>
                    </div>
                </div>
                <div class="col-md-10">
                    <label class="form-label">Notes</label>
                    <textarea wire:model="newNotes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-label-secondary w-100" wire:click="$set('showNewForm', false)">Cancel</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Tabs --}}
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <ul class="nav nav-tabs">
                @foreach(['scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $key => $label)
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
            <div class="row g-3 align-items-end mb-3" wire:ignore>
                <div class="col-md-4">
                    <label class="form-label">Filter by Patient</label>
                    <select id="dialysis-filter-patient" class="form-select select2" data-placeholder="All patients">
                        <option value=""></option>
                        @foreach($patients as $p)
                        <option value="{{ $p->id }}">{{ $p->user->FullName() }} ({{ $p->hospital_no }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

    {{-- Sessions Table --}}
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Scheduled</th>
                        <th>Started</th>
                        <th>Ended</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sessions as $session)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $session->patient->user->FullName() }}</div>
                            <small class="text-muted">{{ $session->patient->hospital_no }}</small>
                        </td>
                        <td>{{ $session->dialysis->name }}</td>
                        <td>{{ $session->scheduled_at->format('d M Y H:i') }}</td>
                        <td>{{ $session->started_at ? $session->started_at->format('d M Y H:i') : '—' }}</td>
                        <td>{{ $session->ended_at ? $session->ended_at->format('d M Y H:i') : '—' }}</td>
                        <td>₦{{ number_format($session->amount_billed ?? 0, 2) }}</td>
                        <td>
                            <span class="badge {{ $session->status_badge }}">
                                {{ ucfirst(str_replace('_', ' ', $session->status)) }}
                            </span>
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
                                    @if($session->status === 'scheduled')
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            wire:click="updateStatus({{ $session->id }}, 'in_progress')">
                                            <i class="ti tabler-player-play me-2"></i> Start Session
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="javascript:void(0)"
                                            wire:click="cancel({{ $session->id }})">
                                            <i class="ti tabler-x me-2"></i> Cancel
                                        </a>
                                    </li>
                                    @endif
                                    @if($session->status === 'in_progress')
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            wire:click="updateStatus({{ $session->id }}, 'completed')">
                                            <i class="ti tabler-check me-2"></i> Mark Completed
                                        </a>
                                    </li>
                                    @endif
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', initDialysisFilterSelect2);
document.addEventListener('livewire:navigated', initDialysisFilterSelect2);

function initDialysisFilterSelect2() {
    var $filterPatient = $('#dialysis-filter-patient');
    if ($filterPatient.length && !$filterPatient.hasClass('select2-hidden-accessible')) {
        $filterPatient.select2({ placeholder: 'All patients', allowClear: true, width: '100%' });
    }
    $filterPatient.off('change.dialysis').on('change.dialysis', function() {
        @this.set('patientId', $(this).val() || '');
    });
}
</script>
@endpush
