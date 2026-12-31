<div>
    <form wire:submit.prevent="addNote" class="mb-3">
        <textarea wire:model="content" class="form-control mb-2" rows="2"
                  placeholder="Add a clinical note..."></textarea>
        @error('content') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
        <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled">
            <i class="ti tabler-plus me-1"></i> Add Note
        </button>
    </form>

    @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif

    @forelse($notes as $note)
        <div class="border rounded p-2 mb-2">
            <div class="d-flex justify-content-between align-items-start">
                <small class="text-muted">
                    <i class="ti tabler-user me-1"></i>{{ $note->user?->firstname }} {{ $note->user?->lastname }}
                    &middot; {{ $note->created_at->format('d M Y H:i') }}
                </small>
                @if($note->user_id === auth()->id() || auth()->user()?->hasRole('admin'))
                    <button type="button" class="btn btn-sm btn-icon btn-text-danger"
                            wire:click="deleteNote({{ $note->id }})"
                            wire:confirm="Delete this note?">
                        <i class="ti tabler-trash"></i>
                    </button>
                @endif
            </div>
            <div class="mt-1" style="white-space: pre-wrap;">{{ $note->content }}</div>
        </div>
    @empty
        <p class="text-muted small mb-0">No notes yet.</p>
    @endforelse
</div>
