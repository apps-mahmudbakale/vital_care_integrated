<div>
    <div class="card mb-6">
        <div class="card-header"><h5 class="card-title mb-0">Disinfection Logs</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Performed</th><th>Session</th><th>Machines</th><th>Types</th><th>Disinfectant</th><th>State</th><th>Done / Reviewed By</th>@can('update-dialysis')<th style="width: 100px;"></th>@endcan</tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->performed_at?->format('d M Y H:i') }}</td>
                            <td>
                                @if($log->session)
                                <a href="{{ route('app.dialysis.show', $log->session) }}">{{ $log->session->session_no }}</a>
                                @else <span class="text-muted">—</span> @endif
                            </td>
                            <td>{{ $log->machines->pluck('serial_no')->join(', ') ?: '—' }}</td>
                            <td>{{ $log->types->pluck('name')->join(', ') ?: '—' }}</td>
                            <td>{{ $log->disinfectant?->name ?? '—' }}</td>
                            <td>
                                @if($log->reviewed_by_id)
                                <span class="badge bg-label-{{ $log->passed ? 'success' : 'danger' }}">{{ $log->passed ? 'Passed' : 'Failed' }}</span>
                                @elseif($log->complete)
                                <span class="badge bg-label-info">Awaiting review</span>
                                @else
                                <span class="badge bg-label-warning">Incomplete</span>
                                @endif
                            </td>
                            <td>
                                {{ $log->doneBy?->FullName() ?? 'System' }}
                                @if($log->reviewedBy)<br><small class="text-muted">{{ $log->reviewedBy->FullName() }}</small>@endif
                            </td>
                            @can('update-dialysis')
                            <td>
                                <button class="btn btn-sm btn-icon btn-label-success" wire:click="reviewLog({{ $log->id }}, true)" title="Mark passed">
                                    <i class="ti tabler-check"></i>
                                </button>
                                <button class="btn btn-sm btn-icon btn-label-danger" wire:click="reviewLog({{ $log->id }}, false)" title="Mark failed">
                                    <i class="ti tabler-x"></i>
                                </button>
                            </td>
                            @endcan
                        </tr>
                        @empty
                        <tr><td colspan="{{ auth()->user()?->can('update-dialysis') ? 8 : 7 }}" class="text-center text-muted py-4">No disinfection logs recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('update-dialysis')
    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Record Disinfection</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Session <span class="text-muted small">(optional)</span></label>
                    <select wire:model="sessionId" class="form-select @error('sessionId') is-invalid @enderror">
                        <option value="">— Not linked —</option>
                        @foreach($sessions as $session)
                        <option value="{{ $session->id }}">{{ $session->session_no }} · {{ $session->patient?->user?->FullName() ?? '—' }}</option>
                        @endforeach
                    </select>
                    @error('sessionId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Performed At <span class="text-danger">*</span></label>
                    <input type="datetime-local" wire:model="performedAt" class="form-control @error('performedAt') is-invalid @enderror">
                    @error('performedAt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Disinfectant <span class="text-muted small">(consumable)</span></label>
                    <select wire:model="disinfectantConsumableId" class="form-select @error('disinfectantConsumableId') is-invalid @enderror">
                        <option value="">— None —</option>
                        @foreach($consumables as $consumable)
                        <option value="{{ $consumable->id }}">{{ $consumable->name }}</option>
                        @endforeach
                    </select>
                    @error('disinfectantConsumableId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Comment</label>
                    <input type="text" wire:model="comment" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Machines <span class="text-danger">*</span></label>
                    <div class="border rounded p-2" style="max-height: 120px; overflow-y: auto;">
                        @forelse($machines as $machine)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="{{ $machine->id }}" wire:model="selectedMachines" id="dis-machine-{{ $machine->id }}">
                            <label class="form-check-label" for="dis-machine-{{ $machine->id }}">{{ $machine->serial_no }}</label>
                        </div>
                        @empty
                        <span class="text-muted small">Add machines in Settings → Dialysis first.</span>
                        @endforelse
                    </div>
                    @error('selectedMachines') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Disinfection Types <span class="text-danger">*</span></label>
                    <div class="border rounded p-2" style="max-height: 120px; overflow-y: auto;">
                        @forelse($types as $type)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="{{ $type->id }}" wire:model="selectedTypes" id="dis-type-{{ $type->id }}">
                            <label class="form-check-label" for="dis-type-{{ $type->id }}">{{ $type->name }}</label>
                        </div>
                        @empty
                        <span class="text-muted small">Add disinfection types in Settings → Dialysis first.</span>
                        @endforelse
                    </div>
                    @error('selectedTypes') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 d-flex align-items-center gap-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" wire:model="complete" id="dis-complete">
                        <label class="form-check-label" for="dis-complete">Complete</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" wire:model="passed" id="dis-passed">
                        <label class="form-check-label" for="dis-passed">Passed</label>
                    </div>
                    <button class="btn btn-primary ms-auto" wire:click="addLog">
                        <i class="ti tabler-plus me-1"></i> Record Log
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endcan
</div>
