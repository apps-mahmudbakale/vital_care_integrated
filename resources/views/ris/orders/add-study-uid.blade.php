@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">Upload DICOM Images</h2>
                <div class="text-muted mt-1">Order {{ $risOrder->order_ref }} — {{ $risOrder->subject_name }}</div>
            </div>
            <div class="col-auto">
                <a href="{{ route('app.ris.orders.show', $risOrder) }}" class="btn btn-secondary">
                    <i class="ti tabler-arrow-left me-1"></i> Back to Order
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-wrapper">
    <div class="container-xl">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="ti tabler-upload me-2 text-info"></i>Upload DICOM Images</h3>
                    </div>
                    <div class="card-body">

                        <div class="alert alert-info mb-3">
                            <div class="d-flex align-items-center">
                                <i class="ti tabler-info-circle me-2 fs-5"></i>
                                <div>
                                    <strong>Subject:</strong> {{ $risOrder->subject_name }}<br>
                                    <strong>Modality:</strong> {{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }}
                                </div>
                            </div>
                        </div>

                        <form id="uploadForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="ris_order_id" value="{{ $risOrder->id }}">

                            <div class="mb-3">
                                <label class="form-label">Select DICOM File(s)</label>
                                <input type="file" class="form-control" id="dicom_file" name="dicom_file"
                                       accept=".dcm,.zip" required>
                                <div class="form-text">
                                    Supported formats: .dcm (single file) or .zip (multiple files). Max size: 500MB
                                </div>
                            </div>

                            <div id="upload_progress" class="mb-3" style="display:none;">
                                <div class="progress">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated"
                                         role="progressbar" style="width:0%"></div>
                                </div>
                                <small class="text-muted mt-1 d-block">Uploading to Orthanc server...</small>
                            </div>

                            <div id="upload_status" class="alert" style="display:none;"></div>
                        </form>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a href="{{ route('app.ris.orders.show', $risOrder) }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" form="uploadForm" class="btn btn-primary" id="uploadBtn">
                            <i class="ti tabler-upload me-1"></i> Upload
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).on('submit', '#uploadForm', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const uploadBtn = $('#uploadBtn');
    const progressBar = $('#upload_progress');
    const statusDiv = $('#upload_status');

    uploadBtn.prop('disabled', true);
    progressBar.show();
    statusDiv.hide();

    $.ajax({
        url: '{{ route("api.dicom.upload") }}',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        xhr: function() {
            const xhr = new window.XMLHttpRequest();
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const pct = (e.loaded / e.total) * 100;
                    progressBar.find('.progress-bar').css('width', pct + '%');
                }
            }, false);
            return xhr;
        },
        success: function(response) {
            if (response.success) {
                statusDiv.removeClass('alert-danger').addClass('alert-success')
                    .html('<i class="ti tabler-check me-2"></i>' + response.message)
                    .show();

                setTimeout(function() {
                    Swal.fire({
                        title: 'Success!',
                        text: 'DICOM images uploaded and Study Instance UID linked.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.href = '{{ route("app.ris.orders.show", $risOrder) }}';
                    });
                }, 1000);
            } else {
                statusDiv.removeClass('alert-success').addClass('alert-danger')
                    .html('<i class="ti tabler-alert-circle me-2"></i>' + response.message)
                    .show();
            }
        },
        error: function(xhr) {
            let msg = 'Upload failed. Please try again.';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            statusDiv.removeClass('alert-success').addClass('alert-danger')
                .html('<i class="ti tabler-alert-circle me-2"></i>' + msg)
                .show();
        },
        complete: function() {
            uploadBtn.prop('disabled', false);
            progressBar.hide();
            progressBar.find('.progress-bar').css('width', '0%');
        }
    });
});
</script>
@endpush
@endsection
