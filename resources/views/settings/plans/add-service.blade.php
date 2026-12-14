<form method="POST" action="{{ route('app.config.plan-services.store') }}" id="addServiceForm">
    @csrf
    <div class="modal-header">
        <h5 class="modal-title">Add Service Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body">
        <div class="alert alert-danger d-none" data-errors></div>
        <div class="mb-3">
            <label class="form-label">Category <span class="text-danger">*</span></label>
            <select name="category" id="modalCategory" class="form-select" required>
                <option value="">— Select category —</option>
                @foreach($categories as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3 d-none" id="existingServiceWrap">
            <label class="form-label">Select existing service</label>
            <select name="serviceable_id" id="modalServiceable" class="form-select">
                <option value="">— New / custom service —</option>
            </select>
            <div class="form-text">Leave blank to enter a custom name below.</div>
        </div>
        <div class="mb-3" id="descriptionWrap">
            <label class="form-label">Service name <span class="text-danger">*</span></label>
            <input type="text" name="description" id="modalDescription" class="form-control"
                   placeholder="e.g. General Consultation" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Default Price (Private / self-pay)</label>
            <input type="number" name="price" class="form-control" value="0" step="0.01" min="0">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Service</button>
    </div>
</form>
