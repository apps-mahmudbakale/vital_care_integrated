<div>
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Progress Reports</h5>
        </div>
        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addReport" class="mb-5">
                <div class="mb-3">
                    <label class="form-label">Update Progress</label>
                    <textarea wire:model="report" class="form-control" rows="4" placeholder="Detail the patient's progress..."></textarea>
                    @error('report') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary">Save Report</button>
                </div>
            </form>

            <div class="timeline">
                @forelse($admission->progressReports->sortByDesc('created_at') as $pReport)
                <div class="timeline-item timeline-item-transparent {{ $loop->last ? 'border-transparent' : '' }}">
                    <span class="timeline-point timeline-point-info"></span>
                    <div class="timeline-event">
                        <div class="timeline-header mb-1">
                            <h6 class="mb-0">{{ $pReport->user->FullName() }}</h6>
                            <small class="text-muted">{{ $pReport->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        <p class="mb-2 text-wrap" style="white-space: pre-wrap;">{{ $pReport->report }}</p>
                        @if($pReport->user_id === auth()->id() || auth()->user()->hasRole('Admin'))
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-xs btn-label-danger" wire:click="deleteReport({{ $pReport->id }})" onclick="return confirm('Delete this report?')">
                                <i class="ti tabler-trash me-1"></i> Delete
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-5 text-muted">No progress reports filed yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
