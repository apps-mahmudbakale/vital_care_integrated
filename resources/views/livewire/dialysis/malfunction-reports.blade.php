<div>
    <div class="card mb-6">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0">Malfunction Reports</h5>
            <div class="d-flex gap-1">
                @foreach(\App\Models\DialysisMalfunctionReport::STATUSES as $key => $label)
                <button class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-label-secondary' }}"
                    wire:click="$set('status', '{{ $key }}')">{{ $label }}</button>
                @endforeach
                <button class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : 'btn-label-secondary' }}"
                    wire:click="$set('status', 'all')">All</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Reported</th><th>Machine</th><th>Title</th><th>Severity</th><th>Status</th><th>Resolutions</th>@can('update-dialysis')<th style="width: 190px;"></th>@endcan</tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                        <tr>
                            <td>{{ $report->reported_at?->format('d M Y H:i') }}</td>
                            <td>{{ $report->machine?->serial_no ?? '—' }}</td>
                            <td>
                                <span class="fw-semibold">{{ $report->title }}</span>
                                @if($report->description)<div class="small text-muted">{{ $report->description }}</div>@endif
                            </td>
                            <td><span class="badge bg-label-{{ in_array($report->severity, ['high', 'critical'], true) ? 'danger' : 'warning' }}">{{ ucfirst($report->severity) }}</span></td>
                            <td><span class="badge bg-label-{{ $report->status === 'resolved' || $report->status === 'closed' ? 'success' : 'warning' }}">{{ \App\Models\DialysisMalfunctionReport::STATUSES[$report->status] ?? ucfirst($report->status) }}</span></td>
                            <td>
                                @forelse($report->resolutions as $resolution)
                                <div class="small mb-1">{{ $resolution->description }} <span class="text-muted">{{ $resolution->resolved_at?->format('d M') }}</span></div>
                                @empty
                                <span class="text-muted small">—</span>
                                @endforelse
                            </td>
                            @can('update-dialysis')
                            <td>
                                @if($resolvingReportId === $report->id)
                                <div class="input-group input-group-sm mb-1">
                                    <input type="text" wire:model="resolutionDescription" class="form-control" placeholder="Resolution note">
                                    <button class="btn btn-primary" wire:click="addResolution"><i class="ti tabler-check"></i></button>
                                </div>
                                @error('resolutionDescription') <div class="text-danger small">{{ $message }}</div> @enderror
                                <button class="btn btn-sm btn-label-secondary" wire:click="$set('resolvingReportId', null)">Close</button>
                                @else
                                <button class="btn btn-sm btn-icon btn-label-success" wire:click="openResolution({{ $report->id }})" title="Add resolution">
                                    <i class="ti tabler-check"></i>
                                </button>
                                @endif
                                @if($report->status !== 'resolved')
                                <button class="btn btn-sm btn-icon btn-label-info" wire:click="updateStatus({{ $report->id }}, 'resolved')" title="Mark resolved">
                                    <i class="ti tabler-circle-check"></i>
                                </button>
                                @endif
                                @if($report->status !== 'closed')
                                <button class="btn btn-sm btn-icon btn-label-secondary" wire:click="updateStatus({{ $report->id }}, 'closed')" title="Close report">
                                    <i class="ti tabler-archive"></i>
                                </button>
                                @endif
                            </td>
                            @endcan
                        </tr>
                        @empty
                        <tr><td colspan="{{ auth()->user()?->can('update-dialysis') ? 7 : 6 }}" class="text-center text-muted py-4">No reports in this view.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('update-dialysis')
    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Report a Malfunction</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" wire:model="title" class="form-control @error('title') is-invalid @enderror" placeholder="e.g. Alarm fault">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Machine</label>
                    <select wire:model="machineId" class="form-select @error('machineId') is-invalid @enderror">
                        <option value="">— None —</option>
                        @foreach($machines as $machine)
                        <option value="{{ $machine->id }}">{{ $machine->label }}</option>
                        @endforeach
                    </select>
                    @error('machineId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label">Severity</label>
                    <select wire:model="severity" class="form-select @error('severity') is-invalid @enderror">
                        @foreach(\App\Models\DialysisMalfunctionReport::SEVERITIES as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('severity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Description</label>
                    <input type="text" wire:model="description" class="form-control">
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" wire:click="addReport">
                        <i class="ti tabler-plus me-1"></i> Create Report
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endcan
</div>
