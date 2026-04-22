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
            <p class="fw-bold mb-0 text-dark fs-6">{{ $labRequest->test?->name ?? '—' }}</p>
        </div>
        <div class="col-sm-6 text-sm-end">
            <label class="text-muted small text-uppercase">Priority</label>
            <div>
                <span class="badge bg-{{ $labRequest->priority == 'Emergency' ? 'danger' : ($labRequest->priority == 'Urgent' ? 'warning' : 'primary') }}">
                    {{ $labRequest->priority }}
                </span>
            </div>
        </div>

        <div class="col-12">
            <div class="card bg-label-secondary border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase d-block mb-1">Physician Note</label>
                    <p class="mb-0">{{ $labRequest->request_note ?: 'No specific instructions provided.' }}</p>
                </div>
            </div>
        </div>

        @if($labRequest->findings)
        <div class="col-12">
            <div class="card bg-label-success border-0">
                <div class="card-body p-3">
                    <label class="text-muted small text-uppercase d-block mb-1">Lab Findings</label>
                    <div class="text-dark">{!! nl2br(e($labRequest->findings)) !!}</div>
                </div>
            </div>
        </div>
        @endif


        {{-- Result Items --}}
        @if($labRequest->result)
        @php $result = $labRequest->result->load('items.templateItem.parameter'); @endphp
        <div class="col-12">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0"><i class="ti tabler-test-pipe me-2"></i>Result Items</h6>
                @if($result->is_approved)
                    <span class="badge bg-success"><i class="ti tabler-check icon-xs me-1"></i>Approved</span>
                @else
                    <span class="badge bg-warning">Pending Approval</span>
                @endif
            </div>
            @if($result->items->count())
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Parameter</th>
                            <th>Value</th>
                            <th>Unit</th>
                            <th>Reference</th>
                            <th>Remark</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($result->items as $item)
                        @php $remark = $item->remark; @endphp
                        <tr>
                            <td>{{ $item->templateItem?->parameter?->name ?? $item->templateItem?->name ?? '—' }}</td>
                            <td class="fw-bold {{ $remark == 'High' ? 'text-danger' : ($remark == 'Low' ? 'text-warning' : '') }}">{{ $item->value }}</td>
                            <td>{{ $item->templateItem?->unit ?? '—' }}</td>
                            <td>{{ $item->templateItem?->reference ?? '—' }}</td>
                            <td>
                                @if($remark)
                                <span class="badge bg-label-{{ $remark == 'High' ? 'danger' : ($remark == 'Low' ? 'warning' : 'success') }}">{{ $remark }}</span>
                                @else —
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($result->pathologist_comments)
            <div class="mt-3 p-3 bg-label-secondary rounded">
                <small class="text-muted text-uppercase d-block mb-1">Pathologist Comments</small>
                <p class="mb-0 small">{{ $result->pathologist_comments }}</p>
            </div>
            @endif
            @else
            <div class="text-center py-3 text-muted">
                <i class="ti tabler-clipboard-x icon-lg d-block mb-2"></i>
                No result items recorded yet.
            </div>
            @endif
        </div>
        @else
        <div class="col-12">
            <div class="text-center py-4 rounded" style="border: 2px dashed #dee2e6;">
                <i class="ti tabler-flask-off text-muted d-block mb-2" style="font-size: 2rem;"></i>
                <p class="text-muted mb-0">No result available yet for this request.</p>
            </div>
        </div>
        @endif


        {{-- AI Interpreter Panel --}}
        @php
            $aiReport = \App\Models\LabAiReport::where('lab_request_id', $labRequest->id)->latest()->first();
            $authUser = auth()->user();
            $canApprove = $authUser->hasRole(['Doctor', 'Pathologist', 'Admin']);
        @endphp

        @if($aiReport)
        <div class="col-12">
            <div class="card border-{{ $aiReport->critical_alert ? 'danger' : 'primary' }}">
                <div class="card-header d-flex justify-content-between align-items-center bg-{{ $aiReport->critical_alert ? 'danger text-white' : 'label-primary' }} py-2">
                    <h6 class="mb-0 {{ $aiReport->critical_alert ? 'text-white' : 'text-primary' }}">
                        <i class="ti tabler-robot me-2"></i>AI Lab Interpreter
                        @if($aiReport->critical_alert)
                            <span class="badge bg-white text-danger ms-2">CRITICAL ALERT</span>
                        @endif
                    </h6>
                    <span class="badge bg-{{ $aiReport->status == 'approved' ? 'success' : ($aiReport->status == 'rejected' ? 'danger' : 'warning') }}">
                        {{ ucfirst($aiReport->status) }}
                    </span>
                </div>
                <div class="card-body pt-3">
                    @if($aiReport->status == 'draft' && !$canApprove)
                        <div class="alert alert-info d-flex align-items-center py-2">
                            <i class="ti tabler-hourglass me-2"></i>
                            <div class="small"><strong>Pending Verification.</strong> Interpretation under review.</div>
                        </div>
                    @else
                        @if($aiReport->status == 'draft')
                        <div class="alert alert-warning d-flex align-items-center mb-3 py-2">
                            <i class="ti tabler-alert-circle me-2"></i>
                            <div class="small"><strong>Draft – Requires Verification.</strong></div>
                        </div>
                        <form action="{{ route('app.lab-ai.update', $aiReport->id) }}" method="POST" id="ai-draft-form-modal">@csrf</form>
                        @endif
                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-stethoscope me-1"></i> Clinical Interpretation</h6>
                                @if($aiReport->status == 'draft' && $canApprove)
                                    <textarea name="clinical_interpretation" form="ai-draft-form-modal" class="form-control form-control-sm" rows="3">{{ $aiReport->clinical_interpretation }}</textarea>
                                @else
                                    <div class="bg-light p-2 rounded border small">{{ $aiReport->clinical_interpretation }}</div>
                                @endif
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-user-heart me-1"></i> Patient Explanation</h6>
                                @if($aiReport->status == 'draft' && $canApprove)
                                    <textarea name="patient_explanation" form="ai-draft-form-modal" class="form-control form-control-sm" rows="3">{{ $aiReport->patient_explanation }}</textarea>
                                @else
                                    <div class="bg-label-success p-2 rounded border border-success small">{{ $aiReport->patient_explanation }}</div>
                                @endif
                            </div>
                            <div class="col-12">
                                <h6 class="fw-bold text-dark mb-1 small"><i class="ti tabler-microscope me-1"></i> Technical Comments</h6>
                                @if($aiReport->status == 'draft' && $canApprove)
                                    <textarea name="technical_comment" form="ai-draft-form-modal" class="form-control form-control-sm" rows="2">{{ $aiReport->technical_comment }}</textarea>
                                @else
                                    <div class="bg-label-secondary p-2 rounded border small">{{ $aiReport->technical_comment }}</div>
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
                            <button type="submit" form="ai-draft-form-modal" class="btn btn-sm btn-primary">Save</button>
                            <form action="{{ route('app.lab-ai.approve', $aiReport->id) }}" method="POST" onsubmit="return confirm('Approve and publish?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                            </form>
                        </div>
                        @endif
                        @if($aiReport->status == 'approved')
                        <div class="mt-2 text-end text-muted small">
                            Approved by: <strong>{{ $aiReport->approver->firstname ?? 'Unknown' }}</strong>
                        </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
<div class="modal-footer border-top">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
    @if($labRequest->result?->is_approved)
    <a href="{{ route('app.lab-requests.print', $labRequest->id) }}" target="_blank" class="btn btn-label-success">
        <i class="ti tabler-printer me-1"></i> Print Result
    </a>
    @endif
</div>
