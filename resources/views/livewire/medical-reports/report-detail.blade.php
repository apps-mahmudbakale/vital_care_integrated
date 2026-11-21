<div class="row">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Findings & Notes</h6>
                <span class="badge bg-label-primary">{{ \App\Models\PatientMedicalReport::STATUSES[$report->status] ?? $report->status }}</span>
            </div>
            <div class="card-body">
                @if($report->note)
                    <div class="border rounded p-3 mb-3">{!! $report->note !!}</div>
                @else
                    <p class="text-muted">No findings recorded yet.</p>
                @endif

                <hr>
                <h6 class="mt-3">History</h6>
                @forelse($notes as $note)
                    <div class="border-bottom py-2">
                        <div class="small text-muted">
                            {{ $note->user?->name ?? 'Unknown' }} &middot;
                            {{ $note->isFindings() ? 'Findings' : 'Note' }} &middot;
                            {{ $note->created_at?->format('d M Y H:i') }}
                        </div>
                        <div>{!! $note->body !!}</div>
                    </div>
                @empty
                    <p class="text-muted small">No notes yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @can('update-medical-report')
            @if(!in_array($report->status, [\App\Models\PatientMedicalReport::STATUS_APPROVED, \App\Models\PatientMedicalReport::STATUS_CANCELLED], true))
            <div class="card mb-4">
                <div class="card-header"><h6 class="mb-0">Add note / findings</h6></div>
                <div class="card-body">
                    <label class="form-label small">Type</label>
                    <select class="form-select form-select-sm mb-3" wire:model="noteType">
                        <option value="note">General note</option>
                        <option value="findings" @disabled(!$report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_UNAPPROVED))>Findings (awaiting approval)</option>
                    </select>
                    <x-trix-input id="report-note" name="note" wire:model="note" />
                    @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
                    @error('noteType') <div class="text-danger small">{{ $message }}</div> @enderror
                    <button class="btn btn-primary btn-sm mt-3" wire:click="addNote">Save</button>
                </div>
            </div>
            @endif
        @endcan

        <div class="card">
            <div class="card-header"><h6 class="mb-0">Actions</h6></div>
            <div class="card-body d-flex flex-wrap gap-2">
                @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_UNAPPROVED))
                    @can('update-medical-report')
                        <span class="text-muted small">Add findings to enable approval.</span>
                    @endcan
                @endif
                @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_APPROVED))
                    @can('approve-medical-report')
                    <button class="btn btn-success btn-sm" wire:click="approve">Approve report</button>
                    @endcan
                @endif
                @if($report->canTransitionTo(\App\Models\PatientMedicalReport::STATUS_CANCELLED))
                    @can('cancel-medical-report')
                    <button class="btn btn-danger btn-sm" wire:click="cancel"
                            onclick="confirm('Cancel this report and void its bill?') || event.stopImmediatePropagation()">Cancel report</button>
                    @endcan
                @endif
                <a class="btn btn-label-secondary btn-sm" href="{{ route('app.medical-reports.print', $report) }}" target="_blank">Print</a>
            </div>
        </div>
    </div>
</div>
