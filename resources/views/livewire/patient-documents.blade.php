<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Patient Documents</h5>
            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadForm">
                <i class="ti tabler-upload me-1"></i> Upload Document
            </button>
        </div>
        
        <div class="collapse {{ $errors->any() ? 'show' : '' }}" id="uploadForm" wire:ignore.self>
            <div class="card-body border-bottom">
                <form wire:submit.prevent="save">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" wire:model="title" placeholder="e.g. Lab Result Scan">
                            @error('title') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select class="form-select" wire:model="document_type">
                                <option value="">Select Type</option>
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
                        <div class="col-md-5">
                            <label class="form-label">File</label>
                            <input type="file" class="form-control" wire:model="file">
                            <div wire:loading wire:target="file" class="text-info small mt-1">Uploading...</div>
                            @error('file') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" wire:model="notes" rows="2" placeholder="Start typing..."></textarea>
                            @error('notes') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                <span wire:loading.remove>Save Document</span>
                                <span wire:loading>Saving...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Uploaded By</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($documents as $document)
                    <tr>
                        <td>{{ $document->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <i class="ti tabler-file me-2 text-primary"></i> 
                            <span class="fw-medium">{{ $document->title }}</span>
                        </td>
                        <td><span class="badge bg-label-secondary">{{ $document->document_type }}</span></td>
                        <td>{{ $document->user->firstname }} {{ $document->user->lastname }}</td>
                        <td>
                            @if($document->notes)
                                <span data-bs-toggle="tooltip" title="{{ $document->notes }}">
                                    {{ Str::limit($document->notes, 30) }}
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ Storage::url($document->file_path) }}" target="_blank" class="btn btn-sm btn-icon btn-label-info" title="View/Download">
                                    <i class="ti tabler-download"></i>
                                </a>
                                <button type="button" 
                                    wire:click="delete({{ $document->id }})" 
                                    wire:confirm="Are you sure you want to delete this document?"
                                    class="btn btn-sm btn-icon btn-label-danger" 
                                    title="Delete">
                                    <i class="ti tabler-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <div class="d-flex flex-column align-items-center">
                                <i class="ti tabler-file-off icon-lg mb-2"></i>
                                <p class="mb-0">No documents uploaded yet.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
