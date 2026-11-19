<div>
    {{-- Lifecycle actions --}}
    <div class="card mb-6">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="badge {{ $dialysisSession->status_badge }} fs-6">{{ $dialysisSession->status_label }}</span>
                <span class="text-muted small">Session {{ $dialysisSession->session_no }}</span>
                @if($dialysisSession->outcome)
                <span class="badge bg-label-secondary">{{ $dialysisSession->outcome_label }}</span>
                @endif
            </div>
            @can('update-dialysis')
            <div class="d-flex flex-wrap gap-2">
                @if($dialysisSession->canTransitionTo(\App\Models\DialysisSession::STATUS_IN_PROGRESS))
                <button class="btn btn-sm btn-label-warning" wire:click="startSession" wire:loading.attr="disabled">
                    <i class="ti tabler-player-play me-1"></i> Start Session
                </button>
                @endif
                @if($dialysisSession->canTransitionTo(\App\Models\DialysisSession::STATUS_COMPLETED))
                <button class="btn btn-sm btn-label-success" wire:click="openCompleteForm">
                    <i class="ti tabler-check me-1"></i> Complete
                </button>
                @endif
                @if($dialysisSession->canTransitionTo(\App\Models\DialysisSession::STATUS_CANCELLED))
                <button class="btn btn-sm btn-label-danger" wire:click="cancelSession"
                    onclick="return confirm('Cancel this session? Its bill will be voided.')">
                    <i class="ti tabler-x me-1"></i> Cancel
                </button>
                @endif
            </div>
            @endcan
        </div>

        @if($showCompleteForm)
        <div class="card-footer border-top">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Treatment Outcome <span class="text-danger">*</span></label>
                    <select wire:model="outcome" class="form-select @error('outcome') is-invalid @enderror">
                        <option value="">— Select Outcome —</option>
                        @foreach(\App\Models\DialysisSession::OUTCOMES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('outcome') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-primary" wire:click="completeSession" wire:loading.attr="disabled">
                        <i class="ti tabler-check me-1"></i> Confirm Completion
                    </button>
                    <button class="btn btn-label-secondary" wire:click="$set('showCompleteForm', false)">Close</button>
                </div>
            </div>
        </div>
        @endif
    </div>

    <div class="nav-align-top nav-tabs-shadow mb-6">
        <ul class="nav nav-tabs flex-nowrap" role="tablist" style="overflow-x: auto; overflow-y: hidden;">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#ds-overview" type="button" role="tab"><i class="ti tabler-user-check me-1"></i> Overview</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-room" type="button" role="tab"><i class="ti tabler-map-pin me-1"></i> Room</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-prescription" type="button" role="tab"><i class="ti tabler-file-prescription me-1"></i> Prescription</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-machine" type="button" role="tab"><i class="ti tabler-settings me-1"></i> Machine</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-treatment" type="button" role="tab"><i class="ti tabler-activity me-1"></i> Pre / Post</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-labs" type="button" role="tab"><i class="ti tabler-flask me-1"></i> Labs</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-meds" type="button" role="tab"><i class="ti tabler-pill me-1"></i> Medications</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-measurements" type="button" role="tab"><i class="ti tabler-ruler me-1"></i> Measurements</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-checklist" type="button" role="tab"><i class="ti tabler-list-check me-1"></i> Checklist</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-tasks" type="button" role="tab"><i class="ti tabler-checklist me-1"></i> Nursing Tasks</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-fluid" type="button" role="tab"><i class="ti tabler-droplet me-1"></i> Fluid Chart</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-consumables" type="button" role="tab"><i class="ti tabler-package me-1"></i> Consumables</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-bills" type="button" role="tab"><i class="ti tabler-receipt me-1"></i> Bills</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-notes" type="button" role="tab"><i class="ti tabler-notes me-1"></i> Notes</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ds-consent" type="button" role="tab"><i class="ti tabler-signature me-1"></i> Consent</button></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="ds-overview" role="tabpanel">
                <div class="row">
                    <div class="col-xl-6">
                        <div class="card mb-6">
                            <div class="card-body">
                                <p class="card-text text-uppercase text-body-secondary small mb-0">Session Info</p>
                                <ul class="list-unstyled my-3 py-1">
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-droplet icon-lg"></i><span class="fw-medium mx-2">Type:</span><span>{{ $dialysisSession->dialysis->name }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-calendar icon-lg"></i><span class="fw-medium mx-2">Scheduled:</span><span>{{ $dialysisSession->scheduled_at?->format('d M Y H:i') ?? '—' }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-clock icon-lg"></i><span class="fw-medium mx-2">Slot:</span><span>{{ $dialysisSession->schedule_label }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-player-play icon-lg"></i><span class="fw-medium mx-2">Started:</span><span>{{ $dialysisSession->started_at?->format('d M Y H:i') ?? '—' }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-player-stop icon-lg"></i><span class="fw-medium mx-2">Ended:</span><span>{{ $dialysisSession->ended_at?->format('d M Y H:i') ?? '—' }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-user icon-lg"></i><span class="fw-medium mx-2">Assigned To:</span><span>{{ $dialysisSession->user?->FullName() ?? '—' }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-stethoscope icon-lg"></i><span class="fw-medium mx-2">Nephrologist:</span><span>{{ $dialysisSession->nephrologist?->FullName() ?? '—' }}</span></li>
                                    <li class="d-flex align-items-center mb-4"><i class="ti tabler-heartbeat icon-lg"></i><span class="fw-medium mx-2">Diabetic:</span><span>{{ $dialysisSession->diabetic ? 'Yes' : 'No' }}</span></li>
                                </ul>
                                @if($dialysisSession->presenting_complaint)
                                <p class="card-text text-uppercase text-body-secondary small mb-0">Presenting Complaint</p>
                                <p class="mt-2">{{ $dialysisSession->presenting_complaint }}</p>
                                @endif
                                @if($dialysisSession->treatment_plan)
                                <p class="card-text text-uppercase text-body-secondary small mb-0">Treatment Plan</p>
                                <p class="mt-2">{{ $dialysisSession->treatment_plan }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="ds-room" role="tabpanel">
                <livewire:dialysis.room-schedule :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-prescription" role="tabpanel">
                <livewire:dialysis.prescription-form :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-machine" role="tabpanel">
                <livewire:dialysis.machine-info-form :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-treatment" role="tabpanel">
                <livewire:dialysis.treatment-info :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-labs" role="tabpanel">
                <livewire:dialysis.lab-results :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-meds" role="tabpanel">
                <livewire:dialysis.medications :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-measurements" role="tabpanel">
                <livewire:dialysis.measurements :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-checklist" role="tabpanel">
                <livewire:dialysis.checklist :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-tasks" role="tabpanel">
                <livewire:dialysis.nursing-tasks :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-fluid" role="tabpanel">
                <livewire:dialysis.fluid-chart :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-consumables" role="tabpanel">
                <livewire:dialysis.consumables :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-bills" role="tabpanel">
                <div class="card">
                    <div class="card-header"><h5 class="card-title mb-0">Session Bills</h5></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead class="table-light">
                                    <tr><th>Reference</th><th>Service</th><th>Amount</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($bills as $bill)
                                    <tr>
                                        <td>{{ $bill->bill_ref }}</td>
                                        <td>{{ $bill->service }}</td>
                                        <td>₦{{ number_format($bill->amount, 2) }}</td>
                                        <td><span class="badge bg-label-secondary">{{ ucfirst(str_replace('_', ' ', $bill->status)) }}</span></td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">No bills linked to this session.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="ds-notes" role="tabpanel">
                <livewire:dialysis.notes :dialysisSession="$dialysisSession" />
            </div>
            <div class="tab-pane fade" id="ds-consent" role="tabpanel">
                <livewire:dialysis.consent :dialysisSession="$dialysisSession" />
            </div>
        </div>
    </div>
</div>
