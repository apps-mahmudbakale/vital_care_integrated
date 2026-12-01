<div>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Progress Reports</h5>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#global-modal"
                data-url="{{ route('app.admissions.progress-report.form', $admission) }}" data-size="lg">
                <i class="ti tabler-plus me-1"></i> Add Report
            </button>
        </div>
        <div class="card-body">
            <div class="timeline">
                @forelse($admission->progressReports->sortByDesc('created_at') as $pReport)
                <div class="timeline-item timeline-item-transparent {{ $loop->last ? 'border-transparent' : '' }}">
                    <span class="timeline-point timeline-point-info"></span>
                    <div class="timeline-event">
                        <div class="timeline-header mb-1">
                            <h6 class="mb-0">{{ $pReport->user->FullName() }}</h6>
                            <small class="text-muted">{{ $pReport->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        <div class="mb-2 text-wrap" style="white-space: pre-wrap;">{!! $pReport->report !!}</div>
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
