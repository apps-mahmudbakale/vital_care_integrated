<div class="modal-header border-bottom">
    <h5 class="modal-title">Lab Request Details</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="row g-3">
        <div class="col-sm-6">
            <label class="text-muted small text-uppercase">Patient</label>
            <p class="fw-bold fs-5 mb-0 text-primary">{{ $labRequest->patient->user->FullName() }}</p>
            <small class="text-muted">Hosp. No: {{ $labRequest->patient->hospital_no }}</small>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase">Status</label>
            <div>
                <span class="badge bg-label-{{ $labRequest->status == 'Completed' ? 'success' : ($labRequest->status == 'Processing' ? 'info' : 'secondary') }}">
                    {{ $labRequest->status }}
                </span>
            </div>
            <small class="text-muted">{{ $labRequest->created_at->format('d M Y, H:i') }}</small>
        </div>
        
        <hr class="my-2">
        
        <div class="col-sm-6">
            <label class="text-muted small text-uppercase">Laboratory Test</label>
            <p class="fw-bold mb-0 text-dark fs-6">{{ $labRequest->test->name }}</p>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase">Priority</label>
            <div>
                <span class="badge bg-{{ $labRequest->priority == 'Emergency' ? 'danger' : ($labRequest->priority == 'Urgent' ? 'warning' : 'primary') }}">
                    {{ $labRequest->priority }}
                </span>
            </div>
        </div>

        <div class="col-12 mt-3">
            <div class="card bg-label-secondary border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase d-block mb-1">Physician Note</label>
                    <p class="mb-0">{{ $labRequest->request_note ?: 'No specific instructions provided.' }}</p>
                </div>
            </div>
        </div>

        @if($labRequest->findings)
        <div class="col-12 mt-3">
             <div class="card bg-label-success border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase d-block mb-1">Lab Findings</label>
                    <div class="text-dark">
                        {!! nl2br(e($labRequest->findings)) !!}
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- AI Interpreter Panel -->
        @php
            $aiReport = \App\Models\LabAiReport::where('lab_request_id', $labRequest->id)->latest()->first();
            $user = auth()->user();
            $canApprove = $user->hasRole(['Doctor', 'Pathologist', 'Admin']); 
        @endphp

        <div class="col-12 mt-4">
            <div class="card border-{{ $aiReport && $aiReport->critical_alert ? 'danger' : 'primary' }}">
                <div class="card-header d-flex justify-content-between align-items-center bg-{{ $aiReport && $aiReport->critical_alert ? 'danger text-white' : 'label-primary' }} py-2">
                    <h6 class="mb-0 {{ $aiReport && $aiReport->critical_alert ? 'text-white' : 'text-primary' }}">
                        <i class="ti tabler-robot me-2"></i>AI Lab Interpreter
                        @if($aiReport && $aiReport->critical_alert)
                            <span class="badge bg-white text-danger ms-2">CRITICAL ALERT</span>
                        @endif
                    </h6>
                    @if($aiReport)
                        <span class="badge bg-{{ $aiReport->status == 'approved' ? 'success' : ($aiReport->status == 'rejected' ? 'danger' : 'warning') }}">
                            {{ ucfirst($aiReport->status) }}
                        </span>
                    @endif
                </div>

                <div class="card-body pt-3">
                    @if(!$aiReport)
                        <div class="text-center py-3">
                            <p class="text-muted mb-2 small">No AI interpretation generated.</p>
                            @if($labRequest->status == 'Completed')
                                <div class="alert alert-info py-1 px-2 d-inline-block small mb-0">AI Generation is available during result entry.</div>
                            @else
                                <div class="alert alert-warning py-1 px-2 d-inline-block small mb-0">Complete test to generate AI.</div>
                            @endif
                        </div>
                    @else
                        @if($aiReport->status == 'draft' && !$canApprove)
                            <div class="alert alert-info d-flex align-items-center py-2" role="alert">
                                <i class="ti tabler-hourglass mb-0 me-2"></i>
                                <div class="small">
                                    <strong>Pending Verification.</strong><br>
                                    Interpretation under review.
                                </div>
                            </div>
                        @else
                            @if($aiReport->status == 'draft')
                                <div class="alert alert-warning d-flex align-items-center mb-3 py-2" role="alert">
                                    <i class="ti tabler-alert-circle me-2"></i>
                                    <div class="small">
                                        <strong>Draft – Requires Verification.</strong> 
                                    </div>
                                </div>
                                <form action="{{ route('app.lab-ai.update', $aiReport->id) }}" method="POST" id="ai-draft-form-modal">
                                    @csrf
                                </form>
                            @endif

                            <div class="row g-3">
                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-stethoscope me-1"></i> Clinical Interpretation</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="clinical_interpretation" form="ai-draft-form-modal" class="form-control form-control-sm" rows="3">{{ $aiReport->clinical_interpretation }}</textarea>
                                    @else
                                        <div class="bg-light p-2 rounded border small">
                                            {{ $aiReport->clinical_interpretation }}
                                        </div>
                                    @endif
                                </div>
                                
                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-user-heart me-1"></i> Patient Explanation</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="patient_explanation" form="ai-draft-form-modal" class="form-control form-control-sm" rows="3">{{ $aiReport->patient_explanation }}</textarea>
                                    @else
                                        <div class="bg-label-success p-2 rounded border border-success small">
                                            {{ $aiReport->patient_explanation }}
                                        </div>
                                    @endif
                                </div>

                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-microscope me-1"></i> Technical Comments</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="technical_comment" form="ai-draft-form-modal" class="form-control form-control-sm" rows="2">{{ $aiReport->technical_comment }}</textarea>
                                    @else
                                        <div class="bg-label-secondary p-2 rounded border small">
                                            {{ $aiReport->technical_comment }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if($aiReport->status == 'draft' && $canApprove)
                                <hr class="my-3">
                                <div class="d-flex justify-content-end gap-2">
                                    <form action="{{ route('app.lab-ai.reject', $aiReport->id) }}" method="POST" onsubmit="return confirm('Reject draft?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-label-danger">Reject</button>
                                    </form>
                                    
                                    <button type="submit" form="ai-draft-form-modal" class="btn btn-sm btn-primary">
                                        Save
                                    </button>

                                    <form action="{{ route('app.lab-ai.approve', $aiReport->id) }}" method="POST" onsubmit="return confirm('Approve and publish?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">
                                            Approve
                                        </button>
                                    </form>
                                </div>
                            @endif

                            @if($aiReport->status == 'approved')
                                 <div class="mt-2 text-end text-muted small" style="font-size: 0.75rem;">
                                    Approved by: <strong>{{ $aiReport->approver->firstname ?? 'Unknown' }}</strong>
                                 </div>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>
<div class="modal-footer border-top">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    <a href="{{ route('app.lab-requests.edit', $labRequest->id) }}" class="btn btn-primary">Update Request</a>
</div>
