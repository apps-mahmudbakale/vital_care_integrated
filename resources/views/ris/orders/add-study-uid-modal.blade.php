<div class="modal-header">
    <h5 class="modal-title">Add Study Instance UID</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>

<form action="{{ route('app.ris.orders.store-study-uid', $risOrder) }}" method="POST">
    @csrf
    <div class="modal-body">
        <div class="mb-3">
            <label class="form-label" for="study_instance_uid">Study Instance UID <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('study_instance_uid') is-invalid @enderror" 
                   id="study_instance_uid" name="study_instance_uid" placeholder="Enter the DICOM Study Instance UID" required>
            @error('study_instance_uid')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
            <small class="form-hint">The unique identifier for the DICOM study in Orthanc PACS.</small>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Study UID</button>
    </div>
</form>
