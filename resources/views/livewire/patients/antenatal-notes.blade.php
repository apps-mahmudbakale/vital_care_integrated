<div>
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Antenatal Notes</h5>
        </div>
        <div class="card-body">
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addNote" class="mb-5">
                <div class="mb-3">
                    <label class="form-label">New Note</label>
                    <textarea wire:model="note" class="form-control" rows="3" placeholder="Enter clinical notes, instructions, or observations..."></textarea>
                    @error('note') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
                <div class="text-end">
                    <button type="submit" class="btn btn-primary">Save Note</button>
                </div>
            </form>

            <div class="timeline">
                @forelse($notes as $aNote)
                <div class="timeline-item timeline-item-transparent {{ $loop->last ? 'border-transparent' : '' }}">
                    <span class="timeline-point timeline-point-primary"></span>
                    <div class="timeline-event">
                        <div class="timeline-header mb-1">
                            <h6 class="mb-0">{{ $aNote->user->FullName() }}</h6>
                            <small class="text-muted">{{ $aNote->created_at->format('d M Y, H:i') }}</small>
                        </div>
                        <p class="mb-2 text-wrap" style="white-space: pre-wrap;">{{ $aNote->note }}</p>
                        @if($aNote->user_id === auth()->id() || auth()->user()->hasRole('Admin'))
                        <div class="d-flex justify-content-end">
                            <button class="btn btn-xs btn-label-danger" wire:click="deleteNote({{ $aNote->id }})" onclick="return confirm('Delete this note?')">
                                <i class="ti tabler-trash me-1"></i> Delete
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-5 text-muted">No clinical notes recorded yet for this enrollment.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
