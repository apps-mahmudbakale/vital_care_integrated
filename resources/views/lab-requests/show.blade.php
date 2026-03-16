@extends('layouts.app')

@section('title', 'Laboratory Request Details')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Lab Request Details</h5>
                    <span class="badge bg-label-{{ $labRequest->status == 'Completed' ? 'success' : ($labRequest->status == 'Processing' ? 'info' : 'secondary') }}">
                        {{ $labRequest->status }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="text-muted small text-uppercase">Patient</label>
                            <p class="fw-bold fs-5 mb-0">{{ $labRequest->patient->user->FullName() }}</p>
                            <small class="text-muted">Hosp. No: {{ $labRequest->patient->hospital_no }}</small>
                        </div>
                        <div class="col-sm-6 text-sm-end">
                            <label class="text-muted small text-uppercase">Request Date</label>
                            <p class="fw-medium mb-0">{{ $labRequest->created_at->format('d M Y, H:i') }}</p>
                        </div>
                        <hr class="my-2">
                        <div class="col-sm-6">
                            <label class="text-muted small text-uppercase">Laboratory Test</label>
                            <p class="fw-bold mb-0 text-primary fs-5">{{ $labRequest->test->name }}</p>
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
                            <label class="text-muted small text-uppercase">Physician Note</label>
                            <div class="bg-light p-3 rounded mt-1">
                                {{ $labRequest->request_note ?: 'No specific instructions provided.' }}
                            </div>
                        </div>
                        <div class="col-12 text-center mt-4 pt-2">
                            <a href="{{ route('app.lab-requests.index') }}" class="btn btn-label-secondary me-2">Back to List</a>
                            <a href="{{ route('app.lab-requests.edit', $labRequest->id) }}" class="btn btn-primary">Update Status</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Interpreter Panel -->
            @php
                $aiReport = \App\Models\LabAiReport::where('lab_request_id', $labRequest->id)->latest()->first();
                $user = auth()->user();
                $canApprove = $user->hasRole(['Doctor', 'Pathologist', 'Admin']); 
            @endphp

            <div class="card mb-4 border-{{ $aiReport && $aiReport->critical_alert ? 'danger' : 'primary' }}">
                <div class="card-header d-flex justify-content-between align-items-center bg-{{ $aiReport && $aiReport->critical_alert ? 'danger text-white' : 'label-primary' }}">
                    <h5 class="mb-0 {{ $aiReport && $aiReport->critical_alert ? 'text-white' : 'text-primary' }}">
                        <i class="ti tabler-robot me-2"></i>AI Lab Interpreter
                        @if($aiReport && $aiReport->critical_alert)
                            <span class="badge bg-white text-danger ms-2">CRITICAL ALERT</span>
                        @endif
                    </h5>
                    @if($aiReport)
                        <span class="badge bg-{{ $aiReport->status == 'approved' ? 'success' : ($aiReport->status == 'rejected' ? 'danger' : 'warning') }}">
                            {{ ucfirst($aiReport->status) }}
                        </span>
                    @endif
                </div>

                <div class="card-body pt-4">
                    @if(!$aiReport)
                        <div class="text-center py-4">
                            <p class="text-muted mb-3">No AI interpretation generated for this result yet.</p>
                            @if($labRequest->status == 'Completed')
                                <div class="alert alert-info d-inline-block">AI Generation is available during result entry.</div>
                            @else
                                <div class="alert alert-warning d-inline-block">Lab test must be completed before generating AI analysis.</div>
                            @endif
                        </div>
                    @else
                        @if($aiReport->status == 'draft' && !$canApprove)
                            <div class="alert alert-info d-flex align-items-center" role="alert">
                                <i class="ti tabler-hourglass mb-0 me-2 fs-4"></i>
                                <div>
                                    <strong>Analysis Pending Verification.</strong><br>
                                    The AI-generated interpretation is currently under review by our medical team. Please check back later for the finalized report.
                                </div>
                            </div>
                        @else
                            @if($aiReport->status == 'draft')
                                <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                                    <i class="ti tabler-alert-circle me-2 fs-4"></i>
                                    <div>
                                        <strong>AI Draft – Requires Physician Verification.</strong> 
                                        Please review and edit the interpretation below as needed before approving.
                                    </div>
                                </div>
                                <form action="{{ route('app.lab-ai.update', $aiReport->id) }}" method="POST" id="ai-draft-form">
                                    @csrf
                                </form>
                            @endif

                            <div class="row g-4">
                                <div class="col-md-12">
                                    <h6 class="fw-bold text-dark mb-2"><i class="ti tabler-stethoscope me-1"></i> Clinical Interpretation (Doctor's View)</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="clinical_interpretation" form="ai-draft-form" class="form-control" rows="4">{{ $aiReport->clinical_interpretation }}</textarea>
                                    @else
                                        <div class="bg-light p-3 rounded border">
                                            {{ $aiReport->clinical_interpretation }}
                                        </div>
                                    @endif
                                </div>
                                
                                <div class="col-md-12">
                                    <h6 class="fw-bold text-dark mb-2"><i class="ti tabler-user-heart me-1"></i> Patient Explaination (Patient Friendly)</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="patient_explanation" form="ai-draft-form" class="form-control" rows="4">{{ $aiReport->patient_explanation }}</textarea>
                                    @else
                                        <div class="bg-label-success p-3 rounded border border-success">
                                            {{ $aiReport->patient_explanation }}
                                        </div>
                                    @endif
                                </div>

                                <div class="col-md-12">
                                    <h6 class="fw-bold text-dark mb-2"><i class="ti tabler-microscope me-1"></i> Technical Comments (Pathologist)</h6>
                                    @if($aiReport->status == 'draft' && $canApprove)
                                        <textarea name="technical_comment" form="ai-draft-form" class="form-control" rows="3">{{ $aiReport->technical_comment }}</textarea>
                                    @else
                                        <div class="bg-label-secondary p-3 rounded border">
                                            {{ $aiReport->technical_comment }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if($aiReport->status == 'draft' && $canApprove)
                                <hr class="my-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <form action="{{ route('app.lab-ai.reject', $aiReport->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to reject this AI draft?');">
                                        @csrf
                                        <button type="submit" class="btn btn-label-danger">Reject Draft</button>
                                    </form>
                                    
                                    <button type="submit" form="ai-draft-form" class="btn btn-primary">
                                        <i class="ti tabler-device-floppy me-1"></i> Save Changes
                                    </button>

                                    <form action="{{ route('app.lab-ai.approve', $aiReport->id) }}" method="POST" onsubmit="return confirm('Ensure you have saved any changes before approving. Continue?');">
                                        @csrf
                                        <button type="submit" class="btn btn-success">
                                            <i class="ti tabler-check me-1"></i> Approve & Publish
                                        </button>
                                    </form>
                                </div>
                            @endif

                            @if($aiReport->status == 'approved')
                                 <div class="mt-3 text-end text-muted small">
                                    Approved by: <strong>{{ $aiReport->approver->firstname ?? 'Unknown' }}</strong> on {{ $aiReport->approved_at->format('d M Y H:i') }}
                                 </div>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
