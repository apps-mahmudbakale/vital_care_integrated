<div>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Nursing Notes</h5>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#global-modal"
                data-url="{{ route('app.admissions.nursing-note.form', $admission) }}" data-size="lg">
                <i class="ti tabler-plus me-1"></i> Add Note
            </button>
        </div>
        <div class="card-body">
            <div class="timeline">
                @forelse($admission->nursingNotes->sortByDesc('created_at') as $nNote)
                <div class="timeline-item timeline-item-transparent {{ $loop->last ? 'border-transparent' : '' }}">
                    <span class="timeline-point timeline-point-primary"></span>
                    <div class="timeline-event">
                        <div class="timeline-header mb-1">
                            <h6 class="mb-0">{{ $nNote->user->FullName() }}</h6>
                            <small class="text-muted">{{ $nNote->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        <div class="mb-2 text-wrap" style="white-space: pre-wrap;">{!! $nNote->note !!}</div>
                        @if($nNote->user_id === auth()->id() || auth()->user()->hasRole('Admin'))
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-xs btn-label-danger" wire:click="deleteNote({{ $nNote->id }})" onclick="return confirm('Delete this note?')">
                                <i class="ti tabler-trash me-1"></i> Delete
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-5 text-muted">No nursing notes recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
