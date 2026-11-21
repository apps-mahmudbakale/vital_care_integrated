<div>
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <ul class="nav nav-tabs card-header-tabs">
                @foreach($statuses as $key => $label)
                    <li class="nav-item">
                        <button type="button" class="nav-link {{ $status === $key ? 'active' : '' }}"
                                wire:click="$set('status', '{{ $key }}')">{{ $label }}</button>
                    </li>
                @endforeach
            </ul>
            @can('create-medical-report')
            <button type="button" class="btn btn-primary btn-sm" wire:click="openNewForm">
                <i class="ti tabler-plus me-1"></i> New Request
            </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label small">Patient</label>
                    <select class="form-select form-select-sm" wire:model.live="patientId">
                        <option value="">All patients</option>
                        @foreach($patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->hospital_no }} — {{ $patient->user?->FullName() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($showNewForm)
            <div class="border rounded p-3 mb-3 bg-light">
                <h6 class="mb-3">New medical report request</h6>
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small">Patient</label>
                        <select class="form-select form-select-sm" wire:model="newPatientId">
                            <option value="">Select patient</option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}">{{ $patient->hospital_no }} — {{ $patient->user?->FullName() }}</option>
                            @endforeach
                        </select>
                        @error('newPatientId') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Report</label>
                        <select class="form-select form-select-sm" wire:model="newReportId">
                            <option value="">Select report</option>
                            @foreach($catalog as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                        @error('newReportId') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button class="btn btn-primary btn-sm" wire:click="submitRequest">Submit</button>
                        <button class="btn btn-label-secondary btn-sm" wire:click="$set('showNewForm', false)">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

            @if($showFindingsForm)
            <div class="border rounded p-3 mb-3 bg-light">
                <h6 class="mb-3">Enter findings</h6>
                <x-trix-input id="report-findings" name="findings" wire:model="findings" />
                @error('findings') <div class="text-danger small">{{ $message }}</div> @enderror
                <div class="mt-2 d-flex gap-2">
                    <button class="btn btn-primary btn-sm" wire:click="submitFindings">Save findings</button>
                    <button class="btn btn-label-secondary btn-sm" wire:click="$set('showFindingsForm', false)">Cancel</button>
                </div>
            </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Ref</th><th>Patient</th><th>Report</th><th>Requested by</th><th>Date</th><th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                        <tr>
                            <td><a href="{{ route('app.medical-reports.show', $report) }}">{{ $report->bill_ref }}</a></td>
                            <td>{{ $report->patient?->user?->FullName() ?? '—' }}</td>
                            <td>{{ $report->catalog?->name ?? '—' }}</td>
                            <td>{{ $report->createdBy?->name ?? '—' }}</td>
                            <td>{{ $report->created_at?->format('d M Y H:i') }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a class="btn btn-label-secondary" href="{{ route('app.medical-reports.show', $report) }}">View</a>
                                    @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_UNAPPROVED))
                                        @can('update-medical-report')
                                        <button class="btn btn-label-info" wire:click="openFindingsForm({{ $report->id }})">Findings</button>
                                        @endcan
                                    @endif
                                    @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_APPROVED))
                                        @can('approve-medical-report')
                                        <button class="btn btn-label-success" wire:click="approve({{ $report->id }})">Approve</button>
                                        @endcan
                                    @endif
                                    @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_CANCELLED))
                                        @can('cancel-medical-report')
                                        <button class="btn btn-label-danger" wire:click="cancel({{ $report->id }})"
                                                onclick="confirm('Cancel this report and void its bill?') || event.stopImmediatePropagation()">Cancel</button>
                                        @endcan
                                    @endif
                                    <a class="btn btn-label-secondary" href="{{ route('app.medical-reports.print', $report) }}" target="_blank">Print</a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No reports in this status.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $reports->links() }}
        </div>
    </div>
</div>
