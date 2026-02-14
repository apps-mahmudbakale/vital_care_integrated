<div class="modal-header border-bottom">
    <h5 class="modal-title">Add Study Instance UID</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="{{ route('app.radiology-requests.store-study-uid', $radiologyRequest->id) }}" method="POST" id="study-uid-form">
    @csrf
    <div class="modal-body p-4">
        <div class="row g-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>Patient:</strong> {{ $radiologyRequest->patient->user->FullName() }} <br>
                    <strong>Test:</strong> {{ $radiologyRequest->test->name }}
                </div>
            </div>
            
            <div class="col-12">
                <label class="form-label fw-medium">Study Instance UID <span class="text-danger">*</span></label>
                <input type="text" name="study_instance_uid" class="form-control @error('study_instance_uid') is-invalid @enderror" 
                       value="{{ old('study_instance_uid', $radiologyRequest->study_instance_uid) }}"
                       placeholder="Enter DICOM Study Instance UID..." required>
                @error('study_instance_uid')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">
                    This unique identifier links the request to DICOM images and enables the OHIF viewer.
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer border-top p-4">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="save-study-uid-btn">
            <span class="spinner-border spinner-border-sm me-1 d-none" id="loading-spinner"></span>
            <i class="ti ti-device-floppy me-1"></i> Save Study UID
        </button>
    </div>
</form>

<script>
document.getElementById('study-uid-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const form = this;
    const btn = document.getElementById('save-study-uid-btn');
    const spinner = document.getElementById('loading-spinner');
    const formData = new FormData(form);
    
    btn.disabled = true;
    spinner.classList.remove('d-none');
    
    console.log('Form submitted with StudyInstanceUID:', formData.get('study_instance_uid'));
    
    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': formData.get('_token')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal
            $('#global-modal').modal('hide');
            
            // Show success message
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Success!',
                    text: data.message,
                    icon: 'success',
                    timer: 3000,
                    showConfirmButton: false
                });
            }
            
            // Refresh the page to show updated data
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            throw new Error(data.message || 'Unknown error occurred');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Error!',
                text: error.message || 'Failed to save Study Instance UID',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    })
    .finally(() => {
        btn.disabled = false;
        spinner.classList.add('d-none');
    });
});
</script>