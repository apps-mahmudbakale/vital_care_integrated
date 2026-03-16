<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Procedure Notes</h5>
        </div>
        <div class="card-body">
            @if (session()->has('message'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('message') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session()->has('error'))
                <div class="alert alert-danger alert-dismissible" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addNote" class="mb-4">
                <div class="mb-3">
                    <label class="form-label" for="note">New Note</label>
                    <textarea id="note" class="form-control @error('note') is-invalid @enderror" placeholder="Enter procedure note details..." wire:model="note" rows="3"></textarea>
                    @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-primary" type="submit">
                    <i class="ti tabler-plus me-1"></i> Add Note
                </button>
            </form>

            <hr>

            @if($notes->count() > 0)
                <div class="mt-4">
                    @foreach($notes as $note)
                        <div class="d-flex align-items-start mb-4">
                            <div class="avatar avatar-sm me-3">
                                <span class="avatar-initial rounded-circle bg-label-primary">{{ strtoupper(substr($note->user->name, 0, 1)) }}</span>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <h6 class="mb-0">{{ $note->user->name }}</h6>
                                        <small class="text-muted">{{ $note->created_at->format('d M Y H:i') }} ({{ $note->created_at->diffForHumans() }})</small>
                                    </div>
                                    @if($note->user_id === Auth::id())
                                        <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" wire:click="deleteNote({{ $note->id }})" title="Delete Note" onclick="return confirm('Are you sure you want to delete this note?')">
                                            <i class="ti tabler-trash icon-sm"></i>
                                        </button>
                                    @endif
                                </div>
                                <div class="bg-label-secondary p-3 rounded">
                                    {!! nl2br(e($note->note)) !!}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center text-muted my-4">
                    <i class="ti tabler-notes icon-xl mb-2"></i>
                    <p>No notes recorded for this procedure yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>
