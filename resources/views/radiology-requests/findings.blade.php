<div class="modal-header border-bottom py-3">
    <div class="d-flex align-items-center">
        <div class="avatar avatar-md me-3">
            <span class="avatar-initial rounded bg-label-primary">
                <i class="ti tabler-report-medical fs-2"></i>
            </span>
        </div>
        <div>
            <h5 class="modal-title mb-0">Record Radiology Findings</h5>
            <span class="text-muted fw-light">{{ $radiologyRequest->test->name }}</span>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

<div class="modal-body py-4">
    <!-- Patient & Clinical Context Card -->
    <div class="card bg-label-secondary border-0 mb-5">
        <div class="card-body p-4">
            <!-- Patient Basic Info -->
            <div class="row align-items-center mb-3 pb-3 border-bottom border-white border-opacity-50">
                <div class="col-sm-8 text-nowrap">
                    <h5 class="mb-1 text-primary fw-bold">{{ $radiologyRequest->patient->user->FullName() }}</h5>
                    <div class="d-flex gap-4 small text-muted">
                        <span><i class="ti tabler-id me-1"></i><strong>Hosp. No:</strong> {{ $radiologyRequest->patient->hospital_no }}</span>
                        <span><i class="ti tabler-calendar-event me-1"></i><strong>Date:</strong> {{ $radiologyRequest->created_at->format('d M, Y') }}</span>
                    </div>
                </div>
                <div class="col-sm-4 text-sm-end mt-2 mt-sm-0">
                    <span class="badge bg-{{ $radiologyRequest->priority == 'Emergency' ? 'danger' : ($radiologyRequest->priority == 'Urgent' ? 'warning' : 'primary') }} px-3">
                        {{ $radiologyRequest->priority }}
                    </span>
                </div>
            </div>

            <!-- Clinical Notes Section -->
            <div class="row g-4">
                <div class="col-md-6 border-end border-white border-opacity-50">
                    <label class="text-muted small text-uppercase fw-bold mb-1 d-block">
                        <i class="ti tabler-notes me-1"></i> Physician's Request Note
                    </label>
                    <p class="mb-0 text-dark small" style="line-height: 1.5;">
                        {{ $radiologyRequest->request_note ?: 'No specific instructions provided.' }}
                    </p>
                </div>
                <div class="col-md-6">
                    <label class="text-muted small text-uppercase fw-bold mb-1 d-block">
                        <i class="ti tabler-stethoscope me-1"></i> Latest Treatment Plan
                    </label>
                    <p class="mb-0 text-dark small" style="line-height: 1.5;">
                        @php
                            $latestDiagnosis = \App\Models\Diagnosis::where('patient_id', $radiologyRequest->patient_id)
                                ->latest()
                                ->first();
                        @endphp
                        {{ $latestDiagnosis?->treatment_plan ?: 'No active treatment plan found.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('app.radiology-requests.add_findings') }}" method="POST" id="radiology-findings-form" class="mt-2" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="patient_id" value="{{ $radiologyRequest->patient_id }}">
        <input type="hidden" name="radiology_request_id" value="{{ $radiologyRequest->id }}">
        <input type="hidden" name="radiology_test_id" value="{{ $radiologyRequest->radiology_test_id }}">
        
        <div class="mt-4 px-1">
            @php
                $currentUserRadiologist = \App\Models\RadiologistProfile::where('user_id', auth()->id())
                    ->where('is_active', true)
                    ->first();
                $isAdmin = auth()->user()->hasRole('admin');
            @endphp

            @if($isAdmin)
                <label class="form-label fw-bold text-heading">
                    <i class="ti tabler-user-check me-1"></i> Reporting Radiologist <span class="text-danger">*</span>
                </label>
                <select name="radiologist_profile_id" class="form-select" required>
                    <option value="">-- Select Radiologist --</option>
                    @php
                        $radiologists = \App\Models\RadiologistProfile::where('is_active', true)
                            ->with('user:id,firstname,lastname')
                            ->select('id', 'user_id', 'specialization')
                            ->get();
                    @endphp
                    @foreach($radiologists as $radiologist)
                        <option value="{{ $radiologist->id }}">
                            {{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}
                            @if($radiologist->specialization)
                                - {{ $radiologist->specialization }}
                            @endif
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Select the radiologist who is reporting on this study</div>
            @elseif($currentUserRadiologist)
                <input type="hidden" name="radiologist_profile_id" value="{{ $currentUserRadiologist->id }}">
                <div class="alert alert-info d-flex align-items-center">
                    <i class="ti tabler-user-check me-2 fs-4"></i>
                    <div>
                        <strong>Reporting as:</strong> {{ $currentUserRadiologist->user->firstname }} {{ $currentUserRadiologist->user->lastname }}
                        @if($currentUserRadiologist->specialization)
                            ({{ $currentUserRadiologist->specialization }})
                        @endif
                    </div>
                </div>
            @else
                <div class="alert alert-warning d-flex align-items-center">
                    <i class="ti tabler-alert-triangle me-2 fs-4"></i>
                    <div>
                        <strong>Notice:</strong> You don't have a radiologist profile. Please contact an administrator.
                    </div>
                </div>
            @endif
        </div>

        <div class="mt-4 px-1">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label fw-bold text-heading mb-0">
                    <i class="ti tabler-eye me-1"></i> DICOM Viewer
                </label>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="expandViewer()">
                    <i class="ti tabler-arrows-maximize me-1"></i> Expand Viewer
                </button>
            </div>
            <div class="border rounded position-relative" id="viewer-container" style="height: 400px;">
                <!-- Loader -->
                <div id="viewer-loader" class="position-absolute top-50 start-50 translate-middle" style="z-index: 10;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading DICOM images...</span>
                    </div>
                    <p class="text-center text-muted mt-2 small">Loading DICOM images from Orthanc...</p>
                </div>
                
                <iframe 
                    id="ohif-viewer"
                    src="{{ env('ORTHANC_URL', 'http://15.224.62.40:8042') }}/ohif/viewer?StudyInstanceUIDs={{ $radiologyRequest->study_instance_uid }}" 
                    width="100%" 
                    height="100%" 
                    frameborder="0"
                    class="rounded"
                    onload="hideViewerLoader()">
                </iframe>
            </div>
            <div class="form-text">OHIF DICOM viewer for Study Instance UID: <code>{{ $radiologyRequest->study_instance_uid }}</code></div>
        </div>

        <div class="mt-4 px-1">
            <label class="form-label fw-bold text-heading">
                <i class="ti tabler-list-details me-1"></i> Radiologist's Report / Findings <span class="text-danger">*</span>
            </label>
            <input id="x_findings" value="{!! $radiologyRequest->result->findings ?? $radiologyRequest->findings !!}" type="hidden" name="findings">
            <trix-editor input="x_findings" class="form-control" style="min-height: 250px;"></trix-editor>
        </div>
    </form>
</div>

<style>
  .trix-button-group--file-tools { display: none !important; }
  
  /* Fullscreen viewer styles */
  #viewer-fullscreen-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.95);
    z-index: 9999;
    padding: 10px;
  }
  
  #viewer-fullscreen-overlay.active {
    display: flex;
    flex-direction: column;
  }
  
  #viewer-fullscreen-overlay .fullscreen-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    margin-bottom: 10px;
    flex-shrink: 0;
  }
  
  #viewer-fullscreen-overlay .fullscreen-content {
    flex: 1;
    border-radius: 8px;
    overflow: hidden;
    width: 100%;
  }
</style>

<!-- Fullscreen Viewer Overlay -->
<div id="viewer-fullscreen-overlay">
    <div class="fullscreen-header">
        <div class="text-white">
            <h5 class="mb-0">
                <i class="ti tabler-eye me-2"></i>
                DICOM Viewer - {{ $radiologyRequest->patient->user->FullName() }}
            </h5>
            <small class="text-white-50">{{ $radiologyRequest->test->name }}</small>
        </div>
        <button type="button" class="btn btn-light btn-sm" onclick="closeExpandedViewer()">
            <i class="ti tabler-arrows-minimize me-1"></i> Close Fullscreen
        </button>
    </div>
    <div class="fullscreen-content">
        <iframe 
            id="ohif-viewer-fullscreen"
            src=""
            width="100%" 
            height="100%" 
            frameborder="0">
        </iframe>
    </div>
</div>

<script>
    function hideViewerLoader() {
        const loader = document.getElementById('viewer-loader');
        if (loader) {
            loader.style.display = 'none';
        }
    }

    function expandViewer() {
        const overlay = document.getElementById('viewer-fullscreen-overlay');
        const fullscreenIframe = document.getElementById('ohif-viewer-fullscreen');
        const originalIframe = document.getElementById('ohif-viewer');
        
        // Copy the src to fullscreen iframe
        fullscreenIframe.src = originalIframe.src;
        
        // Show overlay
        overlay.classList.add('active');
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
    }
    
    function closeExpandedViewer() {
        const overlay = document.getElementById('viewer-fullscreen-overlay');
        const fullscreenIframe = document.getElementById('ohif-viewer-fullscreen');
        
        // Hide overlay
        overlay.classList.remove('active');
        
        // Clear iframe src to stop loading
        fullscreenIframe.src = '';
        
        // Restore body scroll
        document.body.style.overflow = '';
    }
    
    // Close on ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeExpandedViewer();
        }
    });
</script>

<div class="modal-footer border-top p-4">
    <button type="button" class="btn btn-label-secondary px-4 me-2" data-bs-dismiss="modal">Discard Changes</button>
    <button type="submit" form="radiology-findings-form" class="btn btn-primary px-4">
        <i class="ti tabler-device-floppy me-2"></i> Confirm & Save Findings
    </button>
</div>
