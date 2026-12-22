<div class="modal-header">
    <h5 class="modal-title" id="modalTitle">
        <i class="ti tabler-plus me-2"></i>Misc Charge — {{ $patient->user->FullName() }}
    </h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.patients.misc-charge.store', $patient) }}" method="POST">
    @csrf
    @if($admissionId)
        <input type="hidden" name="admission_id" value="{{ $admissionId }}">
    @endif
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label fw-semibold" for="misc-description">Service Description <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="misc-description" name="description"
                   placeholder="e.g. Miscellaneous procedure, consumables, courier…"
                   value="{{ old('description') }}" required maxlength="255">
            <div class="form-text">For services not registered in the service catalogue. Charged as self-pay.</div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" for="misc-amount">Amount (₦) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="misc-amount" name="amount"
                   placeholder="0.00" step="0.01" min="0.01"
                   value="{{ old('amount') }}" required>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">
            <i class="ti tabler-plus me-1"></i> Add Charge
        </button>
    </div>
</form>
