@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">RIS Order {{ $risOrder->order_ref }}</h2>
            </div>
            <div class="col-auto">
                <a href="{{ route('app.ris.orders.index') }}" class="btn btn-secondary">
                    <i class="ti tabler-arrow-left me-1"></i> Back to Worklist
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-wrapper">
    <div class="container-xl">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible mb-4">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        @endif

        <div class="row">
            {{-- Left: Order Details --}}
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h3 class="card-title mb-0">Order Details</h3>
                        <span class="badge bg-{{ $risOrder->status === 'Pending' ? 'warning' : ($risOrder->status === 'Assigned' ? 'info' : ($risOrder->status === 'Reported' ? 'primary' : 'success')) }}">
                            {{ $risOrder->status }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6"><strong>Subject:</strong> {{ $risOrder->subject_name }}</div>
                            @if($risOrder->external_patient_id)
                            <div class="col-md-6"><strong>Patient ID:</strong> {{ $risOrder->external_patient_id }}</div>
                            @else
                            <div class="col-md-6"><strong>Order Ref:</strong> {{ $risOrder->order_ref }}</div>
                            @endif
                            <div class="col-md-6"><strong>Date of Birth:</strong> {{ $risOrder->subject_dob?->format('M d, Y') ?? 'N/A' }}</div>
                            <div class="col-md-6"><strong>Sex:</strong> {{ $risOrder->subject_sex ?? 'N/A' }}</div>
                            <div class="col-md-6"><strong>Phone:</strong> {{ $risOrder->subject_phone ?? 'N/A' }}</div>
                            <div class="col-md-6">
                                <strong>Priority:</strong>
                                <span class="badge bg-{{ $risOrder->priority === 'STAT' ? 'danger' : ($risOrder->priority === 'Urgent' ? 'warning' : 'secondary') }}">{{ $risOrder->priority }}</span>
                            </div>
                            <div class="col-md-6"><strong>Modality:</strong> {{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }}</div>
                            <div class="col-md-6">
                                <strong>Radiologist:</strong>
                                {{ $risOrder->radiologistProfile ? $risOrder->radiologistProfile->user->firstname.' '.$risOrder->radiologistProfile->user->lastname : '—' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Linked Patient:</strong>
                                @if($risOrder->patient)
                                    <a href="{{ route('app.patients.show', $risOrder->patient) }}">{{ $risOrder->patient->user->firstname }} {{ $risOrder->patient->user->lastname }}</a>
                                @else
                                    <span class="text-muted">Not linked</span>
                                @endif
                            </div>
                            @if($risOrder->referring_clinician)
                            <div class="col-md-6"><strong>Referring Clinician:</strong> {{ $risOrder->referring_clinician }}</div>
                            @endif
                            @if($risOrder->referring_facility)
                            <div class="col-md-6"><strong>Referring Facility:</strong> {{ $risOrder->referring_facility }}</div>
                            @endif
                            @if($risOrder->clinical_indication)
                            <div class="col-12"><strong>Clinical Indication:</strong><p class="mb-0 mt-1">{{ $risOrder->clinical_indication }}</p></div>
                            @endif
                            <div class="col-12">
                                <strong>Study Instance UID:</strong>
                                @if($risOrder->hasStudyUid())
                                    <code class="ms-1">{{ $risOrder->study_instance_uid }}</code>
                                @else
                                    <span class="text-muted ms-1">Not set</span>
                                @endif
                            </div>
                            <div class="col-md-6"><strong>Created By:</strong> {{ $risOrder->createdBy->firstname }} {{ $risOrder->createdBy->lastname }}</div>
                            <div class="col-md-6"><strong>Created At:</strong> {{ $risOrder->created_at->format('M d, Y H:i') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Report card --}}
                @if($risOrder->report)
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h3 class="card-title mb-0"><i class="ti tabler-report-medical me-2 text-primary"></i>Report</h3>
                        <span class="badge bg-{{ $risOrder->report->is_approved ? 'success' : 'warning' }}">
                            {{ $risOrder->report->is_approved ? 'Approved' : 'Pending Approval' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-1"><strong>Radiologist:</strong> {{ $risOrder->report->radiologistProfile->user->firstname }} {{ $risOrder->report->radiologistProfile->user->lastname }}</p>
                        <div class="mt-2">{!! $risOrder->report->findings !!}</div>
                        @if($risOrder->report->is_approved)
                        <hr>
                        <p class="text-muted small mb-0">
                            <strong>Approved by:</strong> {{ $risOrder->report->approvedBy->firstname }} {{ $risOrder->report->approvedBy->lastname }}
                            &nbsp;·&nbsp; {{ $risOrder->report->approved_at->format('M d, Y H:i') }}
                        </p>
                        @endif
                    </div>
                    @if(!$risOrder->report->is_approved && auth()->user()->hasRole(['radiology-supervisor','admin']))
                    <div class="card-footer d-flex gap-2">
                        <form method="POST" action="{{ route('app.ris.reports.approve', $risOrder->report) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="ti tabler-circle-check me-1"></i> Approve Report
                            </button>
                        </form>
                        @if(auth()->id() === $risOrder->report->submitted_by || auth()->user()->hasRole(['admin','radiology-supervisor']))
                        <a href="{{ route('app.ris.reports.edit', $risOrder->report) }}" class="btn btn-label-secondary btn-sm">
                            <i class="ti tabler-edit me-1"></i> Edit
                        </a>
                        @endif
                        <a href="{{ route('app.ris.reports.print', $risOrder->report) }}" class="btn btn-label-primary btn-sm" target="_blank">
                            <i class="ti tabler-printer me-1"></i> Print
                        </a>
                    </div>
                    @else
                    <div class="card-footer">
                        <a href="{{ route('app.ris.reports.print', $risOrder->report) }}" class="btn btn-label-primary btn-sm" target="_blank">
                            <i class="ti tabler-printer me-1"></i> Print Report
                        </a>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- Right: Actions --}}
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title mb-0">Actions</h3></div>
                    <div class="card-body d-flex flex-column gap-2">

                        @if($risOrder->status === 'Pending')
                            <a href="{{ route('app.ris.orders.edit', $risOrder) }}" class="btn btn-sm btn-secondary w-100">
                                <i class="ti tabler-edit me-1"></i> Edit Order
                            </a>
                            @if(auth()->user()->hasRole(['radiology-supervisor', 'admin']))
                                <button class="btn btn-sm btn-primary w-100" data-bs-toggle="modal" data-bs-target="#assignModal">
                                    <i class="ti tabler-user-plus me-1"></i> Assign Radiologist
                                </button>
                            @endif
                        @endif

                        @if($risOrder->isAssigned() && !$risOrder->hasStudyUid())
                            <button class="btn btn-sm btn-info w-100" data-bs-toggle="modal" data-bs-target="#uploadModal">
                                <i class="ti tabler-upload me-1"></i> Upload DICOM Images
                            </button>
                        @endif

                        @if($risOrder->hasStudyUid())
                            <a href="{{ env('ORTHANC_URL','http://localhost:8042') }}/ohif/viewer?StudyInstanceUIDs={{ $risOrder->study_instance_uid }}"
                               class="btn btn-sm btn-info w-100" target="_blank">
                                <i class="ti tabler-eye me-1"></i> View DICOM
                            </a>
                        @endif

                        @if($risOrder->isAssigned() && !$risOrder->isReported())
                            <button class="btn btn-sm btn-success w-100" data-bs-toggle="modal" data-bs-target="#findingsModal">
                                <i class="ti tabler-file-text me-1"></i> Add Findings
                            </button>
                        @endif

                        @if(!$risOrder->patient_id && auth()->user()->hasRole(['radiology-supervisor', 'receptionist', 'admin']))
                            <button class="btn btn-sm btn-warning w-100" data-bs-toggle="modal" data-bs-target="#linkPatientModal">
                                <i class="ti tabler-link me-1"></i> Link Patient
                            </button>
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     UPLOAD DICOM MODAL
═══════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-upload me-2"></i>Upload DICOM Images</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="ris_order_id" value="{{ $risOrder->id }}">
                <div class="modal-body">
                    <div class="alert alert-info d-flex align-items-center mb-3">
                        <i class="ti tabler-info-circle me-2 fs-5"></i>
                        <div><strong>Subject:</strong> {{ $risOrder->subject_name }} &nbsp;·&nbsp; <strong>Modality:</strong> {{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select DICOM File(s)</label>
                        <input type="file" class="form-control" id="dicom_file" name="dicom_file" accept=".dcm,.zip" required>
                        <div class="form-text">Supported: .dcm or .zip (multiple files). Max 500MB.</div>
                    </div>
                    <div id="upload_progress" class="mb-3" style="display:none;">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width:0%"></div>
                        </div>
                        <small class="text-muted mt-1 d-block">Uploading to Orthanc server...</small>
                    </div>
                    <div id="upload_status" class="alert" style="display:none;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="uploadBtn">
                        <i class="ti tabler-upload me-1"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     ADD FINDINGS MODAL (with OHIF viewer)
═══════════════════════════════════════════════════════════ --}}
@if($risOrder->isAssigned() && !$risOrder->isReported())
<div class="modal fade" id="findingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center">
                    <div class="avatar avatar-md me-3">
                        <span class="avatar-initial rounded bg-label-primary">
                            <i class="ti tabler-report-medical fs-2"></i>
                        </span>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0">Submit Findings</h5>
                        <span class="text-muted fw-light">{{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }} — {{ $risOrder->order_ref }}</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body py-4">
                {{-- Subject info --}}
                <div class="card bg-label-secondary border-0 mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center mb-3 pb-3 border-bottom border-white border-opacity-50">
                            <div class="col-sm-8">
                                <h5 class="mb-1 text-primary fw-bold">{{ $risOrder->subject_name }}</h5>
                                <div class="d-flex gap-4 small text-muted">
                                    <span><i class="ti tabler-calendar-event me-1"></i><strong>DOB:</strong> {{ $risOrder->subject_dob?->format('d M Y') ?? 'N/A' }}</span>
                                    <span><i class="ti tabler-gender-bigender me-1"></i>{{ $risOrder->subject_sex ?? 'N/A' }}</span>
                                    <span><i class="ti tabler-calendar me-1"></i>{{ $risOrder->created_at->format('d M Y') }}</span>
                                </div>
                            </div>
                            <div class="col-sm-4 text-sm-end mt-2 mt-sm-0">
                                <span class="badge bg-{{ $risOrder->priority === 'STAT' ? 'danger' : ($risOrder->priority === 'Urgent' ? 'warning' : 'primary') }} px-3">{{ $risOrder->priority }}</span>
                            </div>
                        </div>
                        @if($risOrder->clinical_indication)
                        <div>
                            <label class="text-muted small text-uppercase fw-bold mb-1 d-block"><i class="ti tabler-notes me-1"></i> Clinical Indication</label>
                            <p class="mb-0 text-dark small">{{ $risOrder->clinical_indication }}</p>
                        </div>
                        @endif
                    </div>
                </div>

                <form action="{{ route('app.ris.reports.store', $risOrder) }}" method="POST" id="ris-findings-form">
                    @csrf

                    {{-- Radiologist selector --}}
                    @php
                        $currentUserRadiologist = \App\Models\RadiologistProfile::where('user_id', auth()->id())->where('is_active', true)->first();
                        $isAdmin = auth()->user()->hasRole('admin');
                    @endphp
                    <div class="mb-4 px-1">
                        @if($isAdmin)
                            <label class="form-label fw-bold text-heading"><i class="ti tabler-user-check me-1"></i> Reporting Radiologist <span class="text-danger">*</span></label>
                            <select name="radiologist_profile_id" class="form-select" required>
                                <option value="">-- Select Radiologist --</option>
                                @foreach(\App\Models\RadiologistProfile::where('is_active', true)->with('user:id,firstname,lastname')->get() as $rad)
                                    <option value="{{ $rad->id }}" {{ $risOrder->radiologistProfile?->id === $rad->id ? 'selected' : '' }}>
                                        {{ $rad->user->firstname }} {{ $rad->user->lastname }}{{ $rad->specialization ? ' — '.$rad->specialization : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif($currentUserRadiologist)
                            <input type="hidden" name="radiologist_profile_id" value="{{ $currentUserRadiologist->id }}">
                            <div class="alert alert-info d-flex align-items-center">
                                <i class="ti tabler-user-check me-2 fs-4"></i>
                                <div><strong>Reporting as:</strong> {{ $currentUserRadiologist->user->firstname }} {{ $currentUserRadiologist->user->lastname }}{{ $currentUserRadiologist->specialization ? ' ('.$currentUserRadiologist->specialization.')' : '' }}</div>
                            </div>
                        @else
                            <div class="alert alert-warning d-flex align-items-center">
                                <i class="ti tabler-alert-triangle me-2 fs-4"></i>
                                <div><strong>Notice:</strong> You don't have a radiologist profile. Contact an administrator.</div>
                            </div>
                        @endif
                    </div>

                    {{-- OHIF Viewer --}}
                    @if($risOrder->hasStudyUid())
                    <div class="mb-4 px-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold text-heading mb-0"><i class="ti tabler-eye me-1"></i> DICOM Viewer</label>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="expandRisViewer()">
                                <i class="ti tabler-arrows-maximize me-1"></i> Expand
                            </button>
                        </div>
                        <div class="border rounded position-relative" style="height:400px;">
                            <div id="ris-viewer-loader" class="position-absolute top-50 start-50 translate-middle" style="z-index:10;">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="text-center text-muted mt-2 small">Loading DICOM images...</p>
                            </div>
                            <iframe id="ris-ohif-viewer"
                                src="{{ env('ORTHANC_URL','http://localhost:8042') }}/ohif/viewer?StudyInstanceUIDs={{ $risOrder->study_instance_uid }}"
                                width="100%" height="100%" frameborder="0" class="rounded"
                                onload="document.getElementById('ris-viewer-loader').style.display='none'">
                            </iframe>
                        </div>
                        <div class="form-text">Study UID: <code>{{ $risOrder->study_instance_uid }}</code></div>
                    </div>
                    @else
                    <div class="alert alert-warning mb-4 mx-1">
                        <i class="ti tabler-alert-triangle me-2"></i> No DICOM study linked yet. Upload images first to use the viewer.
                    </div>
                    @endif

                    {{-- Findings --}}
                    <div class="mb-3 px-1">
                        <label class="form-label fw-bold text-heading"><i class="ti tabler-list-details me-1"></i> Findings <span class="text-danger">*</span></label>
                        <input id="ris_findings_input" type="hidden" name="findings" value="">
                        <trix-editor input="ris_findings_input" class="form-control" style="min-height:220px;"></trix-editor>
                    </div>
                </form>
            </div>

            <div class="modal-footer border-top p-4">
                <button type="button" class="btn btn-label-secondary px-4 me-2" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="ris-findings-form" class="btn btn-primary px-4">
                    <i class="ti tabler-device-floppy me-2"></i> Save Findings
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Fullscreen viewer overlay --}}
<div id="ris-viewer-fullscreen-overlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.95);z-index:9999;padding:10px;flex-direction:column;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:15px 20px;background:rgba(255,255,255,.1);border-radius:8px;margin-bottom:10px;flex-shrink:0;">
        <div class="text-white">
            <h5 class="mb-0"><i class="ti tabler-eye me-2"></i>DICOM Viewer — {{ $risOrder->subject_name }}</h5>
            <small class="text-white-50">{{ $risOrder->category?->name ?? $risOrder->test?->category?->name ?? '—' }}</small>
        </div>
        <button type="button" class="btn btn-light btn-sm" onclick="closeRisViewer()">
            <i class="ti tabler-arrows-minimize me-1"></i> Close Fullscreen
        </button>
    </div>
    <div style="flex:1;border-radius:8px;overflow:hidden;">
        <iframe id="ris-ohif-viewer-fullscreen" src="" width="100%" height="100%" frameborder="0"></iframe>
    </div>
</div>
@endif

{{-- Assign Radiologist Modal --}}
@if(auth()->user()->hasRole(['radiology-supervisor', 'admin']))
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('app.ris.orders.assign', $risOrder) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Assign Radiologist</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Radiologist</label>
                        <select class="form-select" name="radiologist_profile_id" required>
                            <option value="">-- Select Radiologist --</option>
                            @foreach(\App\Models\RadiologistProfile::where('is_active', true)->with('user')->get() as $rad)
                                <option value="{{ $rad->id }}">{{ $rad->user->firstname }} {{ $rad->user->lastname }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Link Patient Modal --}}
@if(!$risOrder->patient_id && auth()->user()->hasRole(['radiology-supervisor', 'receptionist', 'admin']))
<div class="modal fade" id="linkPatientModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('app.ris.orders.link-patient', $risOrder) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Link Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Patient</label>
                        <select class="form-select" name="patient_id" required>
                            <option value="">-- Select Patient --</option>
                            @foreach(\App\Models\Patient::with('user')->orderBy('id','desc')->limit(100)->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->user->firstname }} {{ $p->user->lastname }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Link</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<style>.trix-button-group--file-tools { display: none !important; }</style>
<script>
// ── DICOM Upload ──────────────────────────────────────────────────────────────
$(document).on('submit', '#uploadForm', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = $('#uploadBtn');
    const progress = $('#upload_progress');
    const status = $('#upload_status');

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
                setTimeout(() => {
                    $('#uploadModal').modal('hide');
                    Swal.fire({ title: 'Uploaded!', text: 'DICOM images linked successfully.', icon: 'success', timer: 2000, showConfirmButton: false })
                        .then(() => location.reload());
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

// ── OHIF Viewer fullscreen ────────────────────────────────────────────────────
function expandRisViewer() {
    const overlay = document.getElementById('ris-viewer-fullscreen-overlay');
    const fs = document.getElementById('ris-ohif-viewer-fullscreen');
    const orig = document.getElementById('ris-ohif-viewer');
    fs.src = orig.src;
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeRisViewer() {
    const overlay = document.getElementById('ris-viewer-fullscreen-overlay');
    document.getElementById('ris-ohif-viewer-fullscreen').src = '';
    overlay.style.display = 'none';
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeRisViewer(); });
</script>
@endpush
@endsection
