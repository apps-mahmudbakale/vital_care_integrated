<div>
    @if(session('message'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('message') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0"><i class="ti tabler-notes me-2"></i>Add Note</h6>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <textarea wire:model="note" class="form-control @error('note') is-invalid @enderror"
                    rows="3" placeholder="Enter session note..."></textarea>
                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-primary" wire:click="addNote" wire:loading.attr="disabled">
                <span wire:loading wire:target="addNote" class="spinner-border spinner-border-sm me-1"></span>
                <i class="ti tabler-plus me-1" wire:loading.remove wire:target="addNote"></i>
                Add Note
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="mb-0"><i class="ti tabler-list me-2"></i>Session Notes ({{ $notes->count() }})</h6>
        </div>
        <div class="card-body p-0">
            @forelse($notes as $note)
            <div class="d-flex align-items-start p-4 {{ !$loop->last ? 'border-bottom' : '' }}">
                <div class="avatar me-3 flex-shrink-0">
                    <span class="avatar-initial rounded-circle bg-label-primary">
                        {{ strtoupper(substr($note->user->name ?? 'U', 0, 1)) }}
                    </span>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="fw-semibold">{{ $note->user->name ?? 'Unknown' }}</span>
                            <small class="text-muted ms-2">{{ $note->created_at->format('d M Y H:i') }}</small>
                        </div>
                        @if($note->user_id === auth()->id())
                        <button class="btn btn-sm btn-icon btn-label-danger"
                            wire:click="deleteNote({{ $note->id }})"
                            wire:confirm="Delete this note?">
                            <i class="ti tabler-trash icon-xs"></i>
                        </button>
                        @endif
                    </div>
                    <p class="mb-0 mt-1">{{ $note->note }}</p>
                </div>
            </div>
            @empty
            <div class="text-center text-muted py-5">
                <i class="ti tabler-notes-off fs-2 d-block mb-2"></i>
                No notes recorded yet.
            </div>
            @endforelse
        </div>
    </div>
</div>
