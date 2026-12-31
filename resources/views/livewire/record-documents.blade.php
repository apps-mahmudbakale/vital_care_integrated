<div>
    <button type="button" class="btn btn-sm btn-primary mb-3" data-bs-toggle="collapse" data-bs-target="#record-upload-{{ $attachable->getKey() }}">
        <i class="ti tabler-upload me-1"></i> Upload Document
    </button>

    <div class="collapse mb-3" id="record-upload-{{ $attachable->getKey() }}">
        <form wire:submit.prevent="upload">
            <div class="mb-2">
                <input type="text" class="form-control form-control-sm" wire:model="title" placeholder="Title">
                @error('title') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-2">
                <select class="form-select form-select-sm" wire:model="document_type">
                    <option value="">Document type...</option>
                    <option value="Medical Report">Medical Report</option>
                    <option value="Lab Result">Lab Result</option>
                    <option value="Radiology Scan">Radiology Scan</option>
                    <option value="Consent Form">Consent Form</option>
                    <option value="Referral Letter">Referral Letter</option>
                    <option value="Insurance Document">Insurance Document</option>
                    <option value="Other">Other</option>
                </select>
                @error('document_type') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-2">
                <input type="file" class="form-control form-control-sm" wire:model="file">
                <div wire:loading wire:target="file" class="text-info small mt-1">Uploading...</div>
                @error('file') <span class="text-danger small">{{ $message }}</span> @enderror
            </div>
            <div class="mb-2">
                <input type="text" class="form-control form-control-sm" wire:model="notes" placeholder="Notes (optional)">
            </div>
            <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove>Save</span><span wire:loading>Saving...</span>
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif

    <ul class="list-unstyled mb-0">
        @forelse($documents as $document)
            <li class="d-flex justify-content-between align-items-center border-bottom py-2">
                <div class="me-2" style="min-width:0;">
                    <i class="ti tabler-file me-1 text-primary"></i>
                    <span class="fw-medium">{{ $document->title }}</span>
                    <div class="text-muted small">
                        {{ $document->document_type }} &middot; {{ $document->created_at->format('d M Y') }}
                        &middot; {{ $document->user?->firstname }} {{ $document->user?->lastname }}
                    </div>
                </div>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-icon btn-text-primary"
                            wire:click="download({{ $document->id }})" title="Download">
                        <i class="ti tabler-download"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-icon btn-text-danger"
                            wire:click="delete({{ $document->id }})"
                            wire:confirm="Delete this document?">
                        <i class="ti tabler-trash"></i>
                    </button>
                </div>
            </li>
        @empty
            <li class="text-muted small py-2">No documents attached.</li>
        @endforelse
    </ul>
</div>
