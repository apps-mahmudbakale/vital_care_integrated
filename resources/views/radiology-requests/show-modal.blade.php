<div class="modal-header border-bottom">
    <h5 class="modal-title">Radiology Request Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body p-4">
    <div class="row g-4">
        <div class="col-sm-6">
            <label class="text-muted small text-uppercase fw-medium">Patient</label>
            <p class="fw-bold fs-5 mb-1 text-primary">{{ $radiologyRequest->patient->user->FullName() }}</p>
            <small class="text-muted">Hosp. No: {{ $radiologyRequest->patient->hospital_no }}</small>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase fw-medium">Status</label>
            <div class="mb-1">
                <span class="badge bg-label-{{ $radiologyRequest->status == 'Completed' ? 'success' : ($radiologyRequest->status == 'Processing' ? 'info' : 'secondary') }}">
                    {{ $radiologyRequest->status }}
                </span>
            </div>
            <small class="text-muted">{{ $radiologyRequest->created_at->format('d M Y, H:i') }}</small>
        </div>
        
        <div class="col-12">
            <hr class="my-0">
        </div>
        
        <div class="col-sm-6">
            <label class="text-muted small text-uppercase fw-medium">Radiology Test</label>
            <p class="fw-bold mb-0 text-dark fs-6">{{ $radiologyRequest->test->name }}</p>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase fw-medium">Priority</label>
            <div>
                <span class="badge bg-{{ $radiologyRequest->priority == 'Emergency' ? 'danger' : ($radiologyRequest->priority == 'Urgent' ? 'warning' : 'primary') }}">
                    {{ $radiologyRequest->priority }}
                </span>
            </div>
        </div>

        @if($radiologyRequest->study_instance_uid)
        <div class="col-12">
            <div class="card bg-label-info border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Study Instance UID</label>
                    <div class="d-flex align-items-center">
                        <code class="bg-light px-2 py-1 rounded flex-grow-1 me-2">{{ $radiologyRequest->study_instance_uid }}</code>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyToClipboard('{{ $radiologyRequest->study_instance_uid }}')">
                            <i class="ti tabler-copy icon-xs"></i>
                        </button>
                        <a href="http://127.0.0.1:8042/ohif/viewer?StudyInstanceUIDs={{ $radiologyRequest->study_instance_uid }}" class="btn btn-sm btn-primary ms-2" target="_blank">
                            <i class="ti tabler-external-link icon-xs me-1"></i> OHIF Viewer
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="col-12">
            <div class="card bg-label-secondary border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Physician Note</label>
                    <p class="mb-0">{{ $radiologyRequest->request_note ?: 'No specific instructions provided.' }}</p>
                </div>
            </div>
        </div>

        @if($radiologyRequest->findings)
        <div class="col-12">
             <div class="card bg-label-success border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase fw-medium d-block mb-2">Radiology Findings</label>
                    <div class="text-dark">
                        {!! $radiologyRequest->findings !!}
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
<div class="modal-footer border-top p-4">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    @if($radiologyRequest->result?->is_approved)
    <a href="{{ route('app.radiology-requests.print', $radiologyRequest->id) }}" target="_blank" class="btn btn-label-success">
        <i class="ti tabler-printer me-1"></i> Print Result
    </a>
    @endif
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Show success message
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Copied!',
                text: 'Study Instance UID copied to clipboard',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}
</script>
