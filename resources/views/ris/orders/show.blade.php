@extends('layouts.app')

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title">
                    RIS Order {{ $risOrder->order_ref }}
                </h2>
            </div>
            <div class="col-auto">
                <a href="{{ route('app.ris.orders.index') }}" class="btn btn-secondary">
                    Back to Worklist
                </a>
            </div>
        </div>
    </div>
</div>

<div class="page-wrapper">
    <div class="container-xl">
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Order Details</h3>
                        <div class="card-actions">
                            <span class="badge bg-{{ $risOrder->status === 'Pending' ? 'warning' : ($risOrder->status === 'Assigned' ? 'info' : ($risOrder->status === 'Reported' ? 'primary' : 'success')) }}">
                                {{ $risOrder->status }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Subject Name:</strong> {{ $risOrder->subject_name }}
                            </div>
                            <div class="col-md-6">
                                <strong>Order Ref:</strong> {{ $risOrder->order_ref }}
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Date of Birth:</strong> {{ $risOrder->subject_dob?->format('M d, Y') ?? 'N/A' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Sex:</strong> {{ $risOrder->subject_sex ?? 'N/A' }}
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Phone:</strong> {{ $risOrder->subject_phone ?? 'N/A' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Priority:</strong> 
                                <span class="badge bg-{{ $risOrder->priority === 'STAT' ? 'danger' : ($risOrder->priority === 'Urgent' ? 'warning' : 'secondary') }}">
                                    {{ $risOrder->priority }}
                                </span>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Test:</strong> {{ $risOrder->test->name }}
                            </div>
                            <div class="col-md-6">
                                <strong>Category:</strong> {{ $risOrder->test->category->name }}
                            </div>
                        </div>

                        @if($risOrder->referring_clinician)
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Referring Clinician:</strong> {{ $risOrder->referring_clinician }}
                                </div>
                            </div>
                        @endif

                        @if($risOrder->referring_facility)
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Referring Facility:</strong> {{ $risOrder->referring_facility }}
                                </div>
                            </div>
                        @endif

                        @if($risOrder->clinical_indication)
                            <div class="row mb-3">
                                <div class="col-12">
                                    <strong>Clinical Indication:</strong>
                                    <p>{{ $risOrder->clinical_indication }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Assigned Radiologist:</strong> 
                                @if($risOrder->radiologistProfile)
                                    {{ $risOrder->radiologistProfile->user->firstname }} {{ $risOrder->radiologistProfile->user->lastname }}
                                @else
                                    <span class="text-muted">Not assigned</span>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <strong>Linked Patient:</strong> 
                                @if($risOrder->patient)
                                    <a href="{{ route('app.patients.show', $risOrder->patient) }}">
                                        {{ $risOrder->patient->user->firstname }} {{ $risOrder->patient->user->lastname }}
                                    </a>
                                @else
                                    <span class="text-muted">Not linked</span>
                                @endif
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Study Instance UID:</strong> 
                                @if($risOrder->hasStudyUid())
                                    <code>{{ $risOrder->study_instance_uid }}</code>
                                @else
                                    <span class="text-muted">Not set</span>
                                @endif
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Created By:</strong> {{ $risOrder->createdBy->firstname }} {{ $risOrder->createdBy->lastname }}
                            </div>
                            <div class="col-md-6">
                                <strong>Created At:</strong> {{ $risOrder->created_at->format('M d, Y H:i') }}
                            </div>
                        </div>
                    </div>
                </div>

                @if($risOrder->report)
                    <div class="card mt-3">
                        <div class="card-header">
                            <h3 class="card-title">Report</h3>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Status:</strong> 
                                    <span class="badge bg-{{ $risOrder->report->is_approved ? 'success' : 'warning' }}">
                                        {{ $risOrder->report->is_approved ? 'Approved' : 'Pending Approval' }}
                                    </span>
                                </div>
                                <div class="col-md-6">
                                    <strong>Radiologist:</strong> {{ $risOrder->report->radiologistProfile->user->firstname }} {{ $risOrder->report->radiologistProfile->user->lastname }}
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-12">
                                    <strong>Findings:</strong>
                                    <p>{{ $risOrder->report->findings }}</p>
                                </div>
                            </div>
                            @if($risOrder->report->is_approved)
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Approved By:</strong> {{ $risOrder->report->approvedBy->firstname }} {{ $risOrder->report->approvedBy->lastname }}
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Approved At:</strong> {{ $risOrder->report->approved_at->format('M d, Y H:i') }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Actions</h3>
                    </div>
                    <div class="card-body">
                        @if($risOrder->status === 'Pending')
                            <a href="{{ route('app.ris.orders.edit', $risOrder) }}" class="btn btn-sm btn-secondary w-100 mb-2">
                                <i class="ti ti-edit"></i> Edit Order
                            </a>
                            @if(auth()->user()->hasRole(['radiology-supervisor', 'admin']))
                                <button class="btn btn-sm btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#assignModal">
                                    <i class="ti ti-user-plus"></i> Assign Radiologist
                                </button>
                            @endif
                        @endif

                        @if($risOrder->isAssigned() && !$risOrder->hasStudyUid())
                            <a href="{{ route('app.ris.orders.add-study-uid', $risOrder) }}" class="btn btn-sm btn-info w-100 mb-2">
                                <i class="ti ti-plus"></i> Add Study UID
                            </a>
                        @endif

                        @if($risOrder->hasStudyUid())
                            <a href="{{ route('app.ris.orders.viewer', $risOrder) }}" class="btn btn-sm btn-info w-100 mb-2">
                                <i class="ti ti-eye"></i> View DICOM
                            </a>
                        @endif

                        @if($risOrder->isAssigned() && !$risOrder->isReported())
                            <a href="{{ route('app.ris.reports.create', $risOrder) }}" class="btn btn-sm btn-success w-100 mb-2">
                                <i class="ti ti-file-text"></i> Add Findings
                            </a>
                        @endif

                        @if(!$risOrder->patient_id && auth()->user()->hasRole(['radiology-supervisor', 'receptionist', 'admin']))
                            <button class="btn btn-sm btn-warning w-100 mb-2" data-bs-toggle="modal" data-bs-target="#linkPatientModal">
                                <i class="ti ti-link"></i> Link Patient
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Assign Radiologist Modal -->
@if(auth()->user()->hasRole(['radiology-supervisor', 'admin']))
    <div class="modal fade" id="assignModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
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
                            <select class="form-control" name="radiologist_profile_id" required>
                                <option value="">-- Select Radiologist --</option>
                                @foreach(\App\Models\RadiologistProfile::where('is_active', true)->with('user')->get() as $radiologist)
                                    <option value="{{ $radiologist->id }}">
                                        {{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}
                                    </option>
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

<!-- Link Patient Modal -->
@if(!$risOrder->patient_id && auth()->user()->hasRole(['radiology-supervisor', 'receptionist', 'admin']))
    <div class="modal fade" id="linkPatientModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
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
                            <select class="form-control" name="patient_id" required>
                                <option value="">-- Search and Select Patient --</option>
                                @foreach(\App\Models\Patient::with('user')->orderBy('id', 'desc')->limit(100)->get() as $patient)
                                    <option value="{{ $patient->id }}">
                                        {{ $patient->user->firstname }} {{ $patient->user->lastname }}
                                    </option>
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
@endsection
