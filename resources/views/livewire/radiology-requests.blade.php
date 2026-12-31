<div id="radiology-requests-root">
    <!-- Header with New Request Button -->
    <div class="d-flex justify-content-end align-items-center mb-4">
        @if(!$isRadiologist)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRequestModal">
            <i class="ti tabler-plus me-1"></i> New Investigation Request
        </button>
        @endif
    </div>

    <!-- Tabs for Status -->
    <div class="card mb-4">
        <div class="card-header border-bottom">
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'pending' ? 'active' : '' }}" wire:click="setStatus('pending')" href="javascript:void(0)">
                        <i class="ti tabler-clock me-1"></i> Pending Requests
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'awaiting_result' ? 'active' : '' }}" wire:click="setStatus('awaiting_result')" href="javascript:void(0)">
                        <i class="ti tabler-hourglass-high me-1"></i> Awaiting Result Entry
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'awaiting_approval' ? 'active' : '' }}" wire:click="setStatus('awaiting_approval')" href="javascript:void(0)">
                        <i class="ti tabler-alert-circle me-1"></i> Awaiting Approval
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $status === 'approved' ? 'active' : '' }}" wire:click="setStatus('approved')" href="javascript:void(0)">
                        <i class="ti tabler-check me-1"></i> Approved / Completed
                    </a>
                </li>
            </ul>
        </div>

        <!-- Filters -->
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3" wire:ignore>
                    <label class="form-label">Search Patient</label>
                    <select id="radiology-patient-select" class="form-select select2" data-placeholder="Select a patient">
                        <option value=""></option>
                        @foreach($patients as $patient)
                        <option value="{{ $patient->id }}">{{ $patient->user?->FullName() ?? 'Unknown' }} ({{ $patient->hospital_no }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="rr-search">Search</label>
                    <input type="text" id="rr-search" wire:model.live.debounce.400ms="search"
                           class="form-control" placeholder="Name, hospital no or test...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Priority</label>
                    <select wire:model.live="priority" class="form-select">
                        <option value="">All Priorities</option>
                        <option value="Regular">Regular</option>
                        <option value="Urgent">Urgent</option>
                        <option value="Emergency">Emergency</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rr-per-page">Per Page</label>
                    <select id="rr-per-page" wire:model.live="perPage" class="form-select">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" wire:click="$refresh" class="btn btn-sm btn-primary me-1">
                        <i class="icon-base ti tabler-refresh"></i>
                    </button>
                    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-label-secondary">
                        <i class="icon-base ti tabler-x"></i> Clear
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Patient filter select2 is initialised in @push('scripts') below --}}

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">All Radiology Requests</h5>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'created_at' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('created_at')">Date</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'patient_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('patient_name')">Patient</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'test_name' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('test_name')">Test Name</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th class="dt-orderable-asc dt-orderable-desc {{ $sortBy === 'priority' ? 'dt-ordering-' . $sortDirection : '' }}">
                            <span class="dt-column-title" role="button" wire:click="setSortBy('priority')">Priority</span>
                            <span class="dt-column-order"></span>
                        </th>
                        <th>Status</th>
                        <th>Requested By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse($radiologyRequests as $request)
                    <tr>
                        <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('app.patients.show', $request->patient_id) }}" class="fw-medium text-primary">
                                {{ $request->patient?->user?->firstname }} {{ $request->patient?->user?->lastname }}
                            </a>
                        </td>
                        <td>{{ $request->test?->name ?? '—' }}</td>
                        <td>
                            <span class="badge bg-label-{{ $request->priority == 'Emergency' ? 'danger' : ($request->priority == 'Urgent' ? 'warning' : 'primary') }}">
                                {{ $request->priority }}
                            </span>
                        </td>
                        <td>
                            @if($isRadiologist && !$request->result)
                                <span class="badge bg-label-warning">Pending</span>
                            @else
                                <span class="badge bg-label-{{ $request->status == 'Completed' || $request->status == 'completed' ? 'success' : ($request->status == 'cancelled' ? 'danger' : ($request->status == 'Processing' ? 'info' : 'secondary')) }}">
                                    {{ $request->status == 'cancelled' ? 'Cancelled' : $request->status }}
                                </span>
                            @endif
                        </td>
                        <td>{{ $request->user?->firstname }} {{ $request->user?->lastname }}</td>
                        <td>
                            <div class="dropdown">
                                <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end">
                                    @if($request->study_instance_uid == '' && !$request->result?->image)
                                    <a class="dropdown-item" href="javascript:void(0)"
                                        onclick="openUploadModal({{ $request->id }}, '{{ $request->patient?->hospital_no ?? '' }}', '{{ $request->test?->name ?? '' }}')">
                                        <i class="icon-base ti tabler-upload icon-xs me-2"></i> Upload Images
                                    </a>
                                    <!-- <a class="dropdown-item" href="javascript:void(0)"
                                        data-bs-toggle="modal"
                                        data-bs-target="#global-modal"
                                        data-url="{{ route('app.radiology-requests.add-study-uid', $request->id) }}">
                                        <i class="icon-base ti tabler-id icon-xs me-2"></i> Add Study Instance UID
                                    </a> -->
                                    @endif

                                    @if($request->study_instance_uid && $request->status !== 'Completed')
                                    <a class="dropdown-item" href="javascript:void(0)"
                                        data-bs-toggle="modal"
                                        data-bs-target="#global-modal"
                                        data-url="{{ route('app.radiology-requests.findings', $request->id) }}">
                                        <i class="icon-base ti tabler-notebook icon-xs me-2"></i> Record Result / Findings
                                    </a>
                                    @endif

                                    @if($request->result && !$request->result->is_approved && !$request->result->is_rejected && $status === 'awaiting_approval')
                                    <a class="dropdown-item" href="javascript:void(0)"
                                        data-bs-toggle="modal"
                                        data-bs-target="#global-modal"
                                        data-url="{{ route('app.radiology-requests.findings', $request->id) }}">
                                        <i class="icon-base ti {{ $request->result->user_id === auth()->id() ? 'tabler-notebook' : 'tabler-pencil' }} icon-xs me-2"></i>
                                        {{ $request->result->user_id === auth()->id() ? 'Add Finding' : 'Edit Result' }}
                                    </a>
                                    @endif

                                    @if($request->status === 'Completed' && !$request->result?->is_approved && !$request->result?->is_rejected)
                                    @can('approve-radiology-results')
                                    <form action="{{ route('app.radiology-requests.approve', $request->id) }}" method="POST" class="approve-form">
                                        @csrf
                                        <button type="button" class="dropdown-item text-success confirm-approve">
                                            <i class="icon-base ti tabler-check icon-xs me-2"></i> Approve Result
                                        </button>
                                    </form>
                                    @endcan
                                    @endif

                                    @if($request->result?->is_approved)
                                    @can('approve-radiology-results')
                                    <form action="{{ route('app.radiology-requests.reject', $request->id) }}" method="POST" class="reject-form">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="icon-base ti tabler-x icon-xs me-2"></i> Reject Result
                                        </button>
                                    </form>
                                    @endcan
                                    @endif

                                    <a class="dropdown-item" href="javascript:void(0)" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#global-modal" 
                                        data-url="{{ route('app.radiology-requests.show', $request->id) }}">
                                        <i class="icon-base ti tabler-eye icon-xs me-2"></i> View Request
                                    </a>
                                    @if($request->result && $request->result->image)
                                    <a class="dropdown-item" href="{{ route('app.radiology-requests.viewer', $request->id) }}">
                                        <i class="icon-base ti tabler-square-rounded-chevron-right icon-xs me-2 text-primary"></i> Open in OHIF Viewer
                                    </a>
                                    @endif

                                    @if($request->result?->is_approved)
                                    <a class="dropdown-item" href="{{ route('app.radiology-requests.print', $request->id) }}" target="_blank">
                                        <i class="icon-base ti tabler-printer icon-xs me-2"></i> Print Result
                                    </a>
                                    @endif

                                    @if($status === 'awaiting_approval')
                                    <a class="dropdown-item" href="javascript:void(0)" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#global-modal" 
                                        data-url="{{ route('app.radiology-requests.edit', $request->id) }}">
                                        <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                    </a>
                                    @endif
                                    @if(!in_array($request->status, ['Completed', 'completed', 'cancelled'], true))
                                    <form action="{{ route('app.radiology-requests.cancel', $request->id) }}" method="POST" class="reason-form">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="icon-base ti tabler-ban icon-xs me-2"></i> Cancel Request
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">No radiology requests found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="text-muted small">
                Showing {{ $radiologyRequests->firstItem() ?? 0 }} to {{ $radiologyRequests->lastItem() ?? 0 }} of {{ $radiologyRequests->total() }} entries
            </div>
            {{ $radiologyRequests->links() }}
        </div>
    </div>

    <!-- Findings Modal -->
    <div wire:ignore.self class="modal fade" id="findingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Radiology Finding Notes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="saveFindings">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Finding Notes</label>
                            <textarea wire:model="findings" class="form-control" rows="10" placeholder="Enter findings here..."></textarea>
                            @error('findings') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                            <span wire:loading class="spinner-border spinner-border-sm me-1"></span>
                            Save Findings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DICOM Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload DICOM Images</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="uploadForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" id="upload_radiology_request_id" name="radiology_request_id">
                        
                        <div class="alert alert-info mb-3">
                            <div class="d-flex align-items-center">
                                <i class="icon-base ti tabler-info-circle me-2"></i>
                                <div>
                                    <strong>Patient:</strong> <span id="upload_patient_info"></span><br>
                                    <strong>Test:</strong> <span id="upload_test_info"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Select DICOM File(s)</label>
                            <input type="file" class="form-control" id="dicom_file" name="dicom_file" 
                                   accept=".dcm,.zip" required>
                            <div class="form-text">
                                Supported formats: .dcm (single file) or .zip (multiple files). Max size: 500MB
                            </div>
                        </div>

                        <div id="upload_progress" class="mb-3" style="display: none;">
                            <div class="progress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                     role="progressbar" style="width: 0%"></div>
                            </div>
                            <small class="text-muted mt-1 d-block">Uploading to Orthanc server...</small>
                        </div>

                        <div id="upload_status" class="alert" style="display: none;"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="uploadBtn">
                            <i class="icon-base ti tabler-upload me-1"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('livewire:init', function () {

        // ── get the RadiologyRequests component instance ──────────────────────
        function getRadComponent() {
            const el = document.getElementById('radiology-requests-root');
            if (!el) return null;
            const root = el.hasAttribute('wire:id') ? el : el.closest('[wire\\:id]');
            return root ? Livewire.find(root.getAttribute('wire:id')) : null;
        }

        // ── patient filter select2 (outside modal) ────────────────────────────
        function initPatientSelect2() {
            const $sel = $('#radiology-patient-select');
            if (!$sel.length || $sel.hasClass('select2-hidden-accessible')) return;
            $sel.select2({ placeholder: 'Search Patient...', allowClear: true, width: '100%' })
                .on('change', function () {
                    const cmp = getRadComponent();
                    if (cmp) cmp.set('patientId', $(this).val() || '');
                });
        }

        // ── new-request modal: patient select2 ───────────────────────────────
        function initNewPatientSelect2() {
            const $sel = $('#new-request-patient-select');
            if (!$sel.length || $sel.hasClass('select2-hidden-accessible')) return;
            $sel.select2({
                placeholder: 'Search by name or hospital number...',
                allowClear: true,
                width: '100%',
                dropdownParent: $('#newRequestModal')
            }).on('change', function () {
                const cmp = getRadComponent();
                if (cmp) cmp.call('setNewRequestPatient', $(this).val() || null);
            });
        }

        // ── modal lifecycle ───────────────────────────────────────────────────
        const modal = document.getElementById('newRequestModal');
        if (modal) {
            modal.addEventListener('shown.bs.modal', function () {
                initNewPatientSelect2();
            });
            modal.addEventListener('hidden.bs.modal', function () {
                const $sel = $('#new-request-patient-select');
                if ($sel.hasClass('select2-hidden-accessible')) $sel.val(null).trigger('change');
            });
        }

        // ── global Livewire events ────────────────────────────────────────────
        Livewire.on('filtersReset', () => {
            $('#radiology-patient-select').val(null).trigger('change');
        });
        Livewire.on('showPaymentRestrictedAlert', () => {
            Swal.fire({ title: 'Payment Required!', text: 'This service has not been paid for. Please ensure payment is confirmed before adding findings.', icon: 'warning', confirmButtonText: 'Understood' });
        });
        Livewire.on('openFindingsModal',  () => $('#findingsModal').modal('show'));
        Livewire.on('closeFindingsModal', () => $('#findingsModal').modal('hide'));
        Livewire.on('findingsSaved', () => {
            Swal.fire({ title: 'Saved!', text: 'Radiology findings have been recorded successfully.', icon: 'success', timer: 2000, showConfirmButton: false });
        });
        Livewire.on('new-radiology-request-saved', () => {
            $('#newRequestModal').modal('hide');
            Swal.fire({ title: 'Success!', text: 'Radiology request submitted successfully.', icon: 'success', timer: 2000, showConfirmButton: false });
        });

        // ── confirm dialogs ───────────────────────────────────────────────────
        $(document).on('click', '.confirm-approve', function (e) {
            e.preventDefault();
            const form = $(this).closest('.approve-form');
            Swal.fire({ title: 'Approve Result?', text: 'This will finalize the result and allow printing.', icon: 'question', showCancelButton: true, confirmButtonText: 'Yes, Approve', customClass: { confirmButton: 'btn btn-success me-1', cancelButton: 'btn btn-label-secondary' }, buttonsStyling: false })
                .then(r => { if (r.isConfirmed) form.submit(); });
        });
        $(document).on('submit', '.reason-form', function (e) {
            const form = this;
            if (form.dataset.reasonConfirmed === '1') return;
            e.preventDefault();
            Swal.fire({
                title: 'Cancel Radiology Request?',
                input: 'textarea',
                inputLabel: 'Reason',
                inputPlaceholder: 'Why is this request being cancelled?',
                inputAttributes: { maxlength: 500 },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, cancel it',
                confirmButtonColor: '#d33',
                customClass: { confirmButton: 'btn btn-danger me-1', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
                inputValidator: (value) => (!value || !value.trim()) ? 'Please provide a reason.' : undefined,
            }).then((result) => {
                if (!result.isConfirmed) return;
                let input = form.querySelector('input[name="reason"]');
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'reason';
                    form.appendChild(input);
                }
                input.value = result.value;
                form.dataset.reasonConfirmed = '1';
                form.submit();
            });
        });
        $(document).on('submit', '.reject-form', function (e) {
            const form = this;
            if (form.dataset.reasonConfirmed === '1') return;
            e.preventDefault();
            Swal.fire({
                title: 'Reject Result?',
                text: 'The result will be rejected and the request returned for re-reporting.',
                input: 'textarea',
                inputLabel: 'Reason (optional)',
                inputPlaceholder: 'Why is this result being rejected?',
                inputAttributes: { maxlength: 2000 },
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, reject it',
                confirmButtonColor: '#d33',
                customClass: { confirmButton: 'btn btn-danger me-1', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false,
            }).then((result) => {
                if (!result.isConfirmed) return;
                if (result.value && result.value.trim()) {
                    let input = form.querySelector('input[name="rejection_reason"]');
                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'rejection_reason';
                        form.appendChild(input);
                    }
                    input.value = result.value;
                }
                form.dataset.reasonConfirmed = '1';
                form.submit();
            });
        });

        // ── init filter patient select on load ────────────────────────────────
        initPatientSelect2();
    });
    </script>
    @endpush

    @push('scripts')
    <script>
    // ── DICOM upload modal ────────────────────────────────────────────────────
    function openUploadModal(requestId, patientInfo, testInfo) {
        $('#upload_radiology_request_id').val(requestId);
        $('#upload_patient_info').text(patientInfo);
        $('#upload_test_info').text(testInfo);
        $('#upload_status').hide();
        $('#upload_progress').hide();
        $('#uploadForm')[0].reset();
        $('#upload_radiology_request_id').val(requestId);
        $('#uploadModal').modal('show');
    }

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
                        progressBar.find('.progress-bar').css('width', (e.loaded / e.total * 100) + '%');
                    }
                }, false);
                return xhr;
            },
            success: function(response) {
                if (response.success) {
                    statusDiv.removeClass('alert-danger').addClass('alert-success')
                        .html('<i class="ti tabler-check me-2"></i>' + response.message).show();
                    setTimeout(function() {
                        $('#uploadModal').modal('hide');
                        Swal.fire({ title: 'Success!', text: 'DICOM images uploaded successfully.', icon: 'success', timer: 2000, showConfirmButton: false })
                            .then(function() { location.reload(); });
                    }, 1500);
                } else {
                    statusDiv.removeClass('alert-success').addClass('alert-danger')
                        .html('<i class="ti tabler-alert-circle me-2"></i>' + response.message).show();
                }
            },
            error: function(xhr) {
                const errorMsg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Upload failed. Please try again.';
                statusDiv.removeClass('alert-success').addClass('alert-danger')
                    .html('<i class="ti tabler-alert-circle me-2"></i>' + errorMsg).show();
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

    <!-- New Radiology Request Modal -->
    <div class="modal fade" id="newRequestModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ti tabler-plus me-2"></i> New Investigation Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Patient Search -->
                    <div class="mb-4" wire:ignore>
                        <label class="form-label fw-semibold">Select Patient <span class="text-danger">*</span></label>
                        <select id="new-request-patient-select" class="form-select" style="width:100%">
                            <option value=""></option>
                            @foreach($patients as $patient)
                                <option value="{{ $patient->id }}">
                                    {{ $patient->user?->FullName() ?? 'Unknown' }} ({{ $patient->hospital_no }})
                                </option>
                            @endforeach
                        </select>
                        @error('newRequestPatientId') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="form-text">Search by patient name or hospital number</div>
                    </div>

                    <!-- Test Rows -->
                    @foreach($newRows as $index => $row)
                    <div class="card mb-3 border border-label-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Test #{{ $index + 1 }}</h6>
                                @if(count($newRows) > 1)
                                <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeNewRow({{ $index }})">
                                    <i class="ti tabler-trash icon-xs me-1"></i> Remove
                                </button>
                                @endif
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Radiology Test <span class="text-danger">*</span></label>
                                    <input type="hidden"
                                           wire:model="newRows.{{ $index }}.radiology_test_id"
                                           id="rad_test_id_{{ $index }}">
                                    <div wire:ignore
                                         x-data="{
                                            open: false,
                                            search: '',
                                            selected: '',
                                            tests: {{ $radiologyTests->map(fn($t) => ['id' => $t->id, 'label' => $t->name . ' (₦' . number_format($t->price, 2) . ')'])->values()->toJson() }},
                                            get filtered() {
                                                if (!this.search) return this.tests;
                                                const q = this.search.toLowerCase();
                                                return this.tests.filter(t => t.label.toLowerCase().includes(q));
                                            },
                                            pick(test) {
                                                this.selected = test.label;
                                                this.search   = test.label;
                                                this.open     = false;
                                                const el = document.getElementById('rad_test_id_{{ $index }}');
                                                el.value = test.id;
                                                el.dispatchEvent(new Event('input'));
                                            },
                                            clear() {
                                                this.selected = '';
                                                this.search   = '';
                                                const el = document.getElementById('rad_test_id_{{ $index }}');
                                                el.value = '';
                                                el.dispatchEvent(new Event('input'));
                                            }
                                         }"
                                         x-on:click.outside="open = false"
                                         style="position:relative;">
                                        <div class="input-group">
                                            <input type="text"
                                                   class="form-control"
                                                   placeholder="Type to search test..."
                                                   x-model="search"
                                                   x-on:focus="open = true"
                                                   x-on:input="open = true"
                                                   autocomplete="off">
                                            <button type="button"
                                                    class="btn btn-outline-secondary"
                                                    x-show="selected"
                                                    x-on:click="clear()"
                                                    tabindex="-1">
                                                <i class="ti tabler-x" style="font-size:12px;"></i>
                                            </button>
                                        </div>
                                        <div x-show="open && filtered.length > 0"
                                             style="position:absolute;z-index:9999;width:100%;max-height:220px;overflow-y:auto;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;box-shadow:0 4px 12px rgba(0,0,0,.1);">
                                            <template x-for="test in filtered" :key="test.id">
                                                <div x-text="test.label"
                                                     x-on:click="pick(test)"
                                                     style="padding:8px 12px;cursor:pointer;"
                                                     x-on:mouseenter="$el.style.background='#f5f5f9'"
                                                     x-on:mouseleave="$el.style.background='#fff'">
                                                </div>
                                            </template>
                                        </div>
                                        <div x-show="open && filtered.length === 0 && search.length > 0"
                                             style="position:absolute;z-index:9999;width:100%;background:#fff;border:1px solid #d9dee3;border-radius:0 0 6px 6px;padding:8px 12px;color:#a1acb8;">
                                            No tests found.
                                        </div>
                                    </div>
                                    @error("newRows.$index.radiology_test_id") <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Priority</label>
                                    <select wire:model="newRows.{{ $index }}.priority" class="form-select">
                                        <option value="Regular">Regular</option>
                                        <option value="Urgent">Urgent</option>
                                        <option value="Emergency">Emergency</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Note</label>
                                    <input type="text" wire:model="newRows.{{ $index }}.request_note" class="form-control" placeholder="Optional...">
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    <button type="button" class="btn btn-label-primary btn-sm" wire:click="addNewRow">
                        <i class="ti tabler-plus icon-xs me-1"></i> Add Another Test
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" wire:click="submitNewRequest" wire:loading.attr="disabled">
                        <span wire:loading wire:target="submitNewRequest" class="spinner-border spinner-border-sm me-1"></span>
                        Submit Request
                    </button>
                </div>
            </div>
        </div>
    </div>

@script
<script>
    // Persist the selected status tab in the URL hash (no query params) so
    // refresh and browser back/forward restore it.
    (() => {
        const VALID_STATUSES = ['pending', 'awaiting_result', 'awaiting_approval', 'approved'];

        const syncStatusFromHash = () => {
            const hash = window.location.hash.replace('#', '');
            if (VALID_STATUSES.includes(hash) && hash !== $wire.get('status')) {
                $wire.call('setStatus', hash);
            }
        };

        $wire.on('radiology-status-changed', () => {
            const status = $wire.get('status');
            if (window.location.hash !== '#' + status) {
                history.pushState(null, '', '#' + status);
            }
        });

        window.addEventListener('hashchange', syncStatusFromHash);
        window.addEventListener('popstate', syncStatusFromHash);

        syncStatusFromHash();
    })();
</script>
@endscript

</div>
