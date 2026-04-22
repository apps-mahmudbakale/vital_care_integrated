<div>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Filters</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Search</label>
                        <input type="text" class="form-control" placeholder="Subject name or Order Ref" 
                               wire:model.live="search">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" wire:model.live="status">
                            <option value="">-- All --</option>
                            @foreach($statuses as $s)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select class="form-control" wire:model.live="categoryId">
                            <option value="">-- All --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select class="form-control" wire:model.live="priority">
                            <option value="">-- All --</option>
                            @foreach($priorities as $p)
                                <option value="{{ $p }}">{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" wire:model.live="dateFrom">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">To Date</label>
                        <input type="date" class="form-control" wire:model.live="dateTo">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label">Per Page</label>
                        <select class="form-control" wire:model.live="perPage">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                    <tr>
                        <th>Order Ref</th>
                        <th>Subject</th>
                        <th>Test</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Radiologist</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <strong>{{ $order->order_ref }}</strong>
                            </td>
                            <td>{{ $order->subject_name }}</td>
                            <td>{{ $order->category?->name ?? $order->test?->category?->name ?? '—' }}</td>
                            <td>
                                <span class="badge bg-{{ $order->priority === 'STAT' ? 'danger' : ($order->priority === 'Urgent' ? 'warning' : 'secondary') }}">
                                    {{ $order->priority }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $order->status === 'Pending' ? 'warning' : ($order->status === 'Assigned' ? 'info' : ($order->status === 'Reported' ? 'primary' : 'success')) }}">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td>
                                @if($order->radiologistProfile)
                                    {{ $order->radiologistProfile->user->firstname }} {{ $order->radiologistProfile->user->lastname }}
                                @else
                                    <span class="text-muted">--</span>
                                @endif
                            </td>
                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('app.ris.orders.show', $order) }}" class="btn btn-sm btn-primary">
                                    View
                                </a>
                                @if($order->isAssigned() && !$order->hasStudyUid())
                                <button class="btn btn-sm btn-info"
                                    onclick="openRisUploadModal({{ $order->id }}, '{{ addslashes($order->subject_name) }}', '{{ addslashes($order->category?->name ?? $order->test?->category?->name ?? '') }}')">
                                    <i class="ti tabler-upload"></i>
                                </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No orders found
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center">
            {{ $orders->links() }}
        </div>
    </div>

    {{-- DICOM Upload Modal --}}
    <div class="modal fade" id="risUploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="ti tabler-upload me-2"></i>Upload DICOM Images</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="risUploadForm" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="ris_upload_order_id" name="ris_order_id">

                        <div class="alert alert-info mb-3">
                            <div class="d-flex align-items-center">
                                <i class="icon-base ti tabler-info-circle me-2"></i>
                                <div>
                                    <strong>Subject:</strong> <span id="ris_upload_subject"></span><br>
                                    <strong>Test:</strong> <span id="ris_upload_test"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Select DICOM File(s)</label>
                            <input type="file" class="form-control" id="ris_dicom_file" name="dicom_file"
                                   accept=".dcm,.zip" required>
                            <div class="form-text">Supported formats: .dcm (single file) or .zip (multiple files). Max size: 500MB</div>
                        </div>

                        <div id="ris_upload_progress" class="mb-3" style="display:none;">
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width:0%"></div>
                            </div>
                            <small class="text-muted mt-1 d-block">Uploading to Orthanc server...</small>
                        </div>

                        <div id="ris_upload_status" class="alert" style="display:none;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="risUploadBtn">
                            <i class="icon-base ti tabler-upload me-1"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    function openRisUploadModal(orderId, subject, test) {
        $('#ris_upload_order_id').val(orderId);
        $('#ris_upload_subject').text(subject);
        $('#ris_upload_test').text(test);
        $('#ris_upload_status').hide();
        $('#ris_upload_progress').hide();
        $('#risUploadForm')[0].reset();
        $('#ris_upload_order_id').val(orderId);
        $('#risUploadModal').modal('show');
    }

    $(document).on('submit', '#risUploadForm', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const btn = $('#risUploadBtn');
        const progress = $('#ris_upload_progress');
        const status = $('#ris_upload_status');

        btn.prop('disabled', true);
        progress.show();
        status.hide();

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
                        progress.find('.progress-bar').css('width', (e.loaded / e.total * 100) + '%');
                    }
                });
                return xhr;
            },
            success: function(res) {
                if (res.success) {
                    status.removeClass('alert-danger').addClass('alert-success')
                        .html('<i class="ti tabler-check me-2"></i>' + res.message).show();
                    setTimeout(function() {
                        $('#risUploadModal').modal('hide');
                        Swal.fire({
                            title: 'Success!',
                            text: 'DICOM images uploaded and Study Instance UID linked.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    }, 1000);
                } else {
                    status.removeClass('alert-success').addClass('alert-danger')
                        .html('<i class="ti tabler-alert-circle me-2"></i>' + res.message).show();
                }
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message ?? 'Upload failed. Please try again.';
                status.removeClass('alert-success').addClass('alert-danger')
                    .html('<i class="ti tabler-alert-circle me-2"></i>' + msg).show();
            },
            complete: function() {
                btn.prop('disabled', false);
                progress.hide();
                progress.find('.progress-bar').css('width', '0%');
            }
        });
    });
    </script>
    @endpush
</div>
