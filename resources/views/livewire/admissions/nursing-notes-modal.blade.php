<div>
    <form wire:submit.prevent="submitNote" novalidate>
        <div class="modal-header">
            <h5 class="modal-title" id="nursingNotesModalTitle">Add Nursing Note</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <div class="mb-3">
                <label for="nursing_note_field" class="form-label">
                    Note Content <span class="text-danger" aria-label="required">*</span>
                </label>
                <div wire:ignore>
                    <x-trix-input 
                        id="nursing_note_field" 
                        name="note" 
                        wire:model="note"
                        style="min-height: 250px;"
                        aria-describedby="error_note"
                    />
                </div>
                @error('note')
                    <div id="error_note" class="text-danger small d-block mt-2">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:loading.class="opacity-50">
                <span wire:loading.remove>Save Note</span>
                <span wire:loading>
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    Saving...
                </span>
            </button>
        </div>
    </form>
</div>
