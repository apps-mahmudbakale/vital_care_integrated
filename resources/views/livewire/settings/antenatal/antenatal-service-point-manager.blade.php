<div class="card h-100">
    <div class="card-header">
        <h5 class="card-title mb-0">Service Points</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Default fulfilment locations for this branch. The visit wizard starts with these values
            and staff can still override them per visit.
        </p>
        <form wire:submit.prevent="save">
            <div class="row g-3">
                @foreach(['laboratory' => 'Laboratory', 'radiology' => 'Radiology / Scan', 'pharmacy' => 'Pharmacy'] as $key => $label)
                    <div class="col-md-4">
                        <label class="form-label">{{ $label }}</label>
                        <select class="form-select @error($key) is-invalid @enderror" wire:model="{{ $key }}">
                            <option value="">Default (no override)</option>
                            @foreach($this->locationOptions as $option)
                                <option value="{{ $option->key }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="ti tabler-device-floppy me-1"></i> Save service points
                </button>
            </div>
        </form>
    </div>
</div>
