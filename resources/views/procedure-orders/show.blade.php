@extends('layouts.app')

@section('title', 'Procedure Profile - ' . $patient->user->FullName())

@section('content')
<!-- Content -->
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-6">
                <div class="user-profile-header-banner" style="background-color: #7367F0; height: 150px;">
                </div>
                <div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-5">
                    <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image" class="d-block h-auto ms-0 ms-sm-6 rounded-circle user-profile-img" style="width: 120px; border: 5px solid #fff;" />
                    </div>
                    <div class="flex-grow-1 mt-3 mt-lg-5">
                        <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
                            <div class="user-profile-info">
                                <h4 class="mb-2 mt-lg-6">{{ $patient->user->FullName() }} 
                                    <span class="badge {{ $procedureOrder->status == 'completed' ? 'bg-label-success' : ($procedureOrder->status == 'in_progress' ? 'bg-label-warning' : ($procedureOrder->status == 'cancelled' ? 'bg-label-danger' : 'bg-label-secondary')) }} ms-2">
                                        {{ ucfirst(str_replace('_', ' ', $procedureOrder->status)) }} Procedure
                                    </span>
                                </h4>
                                <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 my-2">
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-gender-female icon-lg"></i><span class="fw-medium">{{ $patient->gender }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-id-badge icon-lg"></i><span class="fw-medium">{{ app(App\Settings\SystemSettings::class)->hospital_number_prefix ?: 'EMR' }}{{ $patient->hospital_no }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-activity icon-lg"></i><span class="fw-medium">{{ $procedureOrder->procedure->name }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-calendar icon-lg"></i><span class="fw-medium"> Created {{ $procedureOrder->created_at->format('d M Y H:i') }}</span>
                                    </li>
                                    @if($procedureOrder->notes)
                                    <li class="list-inline-item d-flex gap-2 align-items-center w-100 mt-2">
                                        <i class="icon-base ti tabler-notes icon-lg"></i><span class="fw-medium text-muted">Notes: {{ $procedureOrder->notes }}</span>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                @if($procedureOrder->status !== 'completed' && $procedureOrder->status !== 'cancelled')
                                <form action="{{ route('app.procedure-orders.update', $procedureOrder->id) }}" method="POST" onsubmit="return confirm('Change status?')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="{{ $procedureOrder->status == 'pending' ? 'in_progress' : 'completed' }}">
                                    <button type="submit" class="btn btn-{{ $procedureOrder->status == 'pending' ? 'warning' : 'success' }}">
                                        <i class="icon-base ti tabler-check icon-xs me-2"></i>{{ $procedureOrder->status == 'pending' ? 'Start Procedure' : 'Mark Completed' }}
                                    </button>
                                </form>
                                <form action="{{ route('app.procedure-orders.update', $procedureOrder->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this procedure?')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="btn btn-danger">
                                        <i class="icon-base ti tabler-x icon-xs me-2"></i>Cancel
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--/ Header -->

    <!-- Financial Summary Cards -->
    <div class="row g-6 mb-6">
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="icon-base ti tabler-wallet icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($wallet_balance, 2) }}</h4>
                    </div>
                    <p class="mb-0">Wallet Balance</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="icon-base ti tabler-receipt-off icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦ {{ number_format($outstanding_balance, 2) }}</h4>
                    </div>
                    <p class="mb-0">Outstanding Balance</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="icon-base ti tabler-activity icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0 text-truncate" title="{{ $procedureOrder->procedure->name }}">{{ Str::limit($procedureOrder->procedure->name, 15) }}</h4>
                    </div>
                    <p class="mb-0">Procedure</p>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="icon-base ti tabler-clock icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">{{ $procedureOrder->created_at->diffForHumans(null, true) }}</h4>
                    </div>
                    <p class="mb-0">Length of Stay</p>
                </div>
            </div>
        </div>
    </div>
    <!--/ Financial Summary Cards -->

    <!-- Navbar pills -->
    <div class="row">
        <div class="col-md-12">
            <div class="nav-align-top nav-tabs-shadow mb-6">
                <ul class="nav nav-tabs flex-nowrap" id="profileTabs" role="tablist" style="overflow-x: auto; overflow-y: hidden;">
                    <li class="nav-item">
                        <button class="nav-link active" id="checklist-tab" data-bs-toggle="tab" data-bs-target="#checklist" type="button" role="tab" aria-controls="checklist" aria-selected="true">
                            <i class="icon-base ti tabler-checkup-list icon-sm me-1_5"></i> Checklist
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="nursing-tasks-tab" data-bs-toggle="tab" data-bs-target="#nursing-tasks" type="button" role="tab" aria-controls="nursing-tasks" aria-selected="false">
                            <i class="icon-base ti tabler-checkbox icon-sm me-1_5"></i> Nursing Tasks
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="nursing-notes-tab" data-bs-toggle="tab" data-bs-target="#nursing-notes" type="button" role="tab" aria-controls="nursing-notes" aria-selected="false">
                            <i class="icon-base ti tabler-notes icon-sm me-1_5"></i> Procedure Notes
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="consumables-tab" data-bs-toggle="tab" data-bs-target="#consumables" type="button" role="tab" aria-controls="consumables" aria-selected="false">
                            <i class="icon-base ti tabler-first-aid-kit icon-sm me-1_5"></i> Consumables
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="consent-tab" data-bs-toggle="tab" data-bs-target="#consent" type="button" role="tab" aria-controls="consent" aria-selected="false">
                            <i class="icon-base ti tabler-file-signature icon-sm me-1_5"></i> Consent Form
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="false">
                            <i class="icon-base ti tabler-user-check icon-sm me-1_5"></i> Overview
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab" aria-controls="history" aria-selected="false">
                            <i class="icon-base ti tabler-history icon-sm me-1_5"></i> Visit History
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="vitals-tab" data-bs-toggle="tab" data-bs-target="#vitals" type="button" role="tab" aria-controls="vitals" aria-selected="false">
                            <i class="icon-base ti tabler-activity icon-sm me-1_5"></i> Vital Signs
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="allergies-tab" data-bs-toggle="tab" data-bs-target="#allergies" type="button" role="tab" aria-controls="allergies" aria-selected="false">
                            <i class="icon-base ti tabler-virus icon-sm me-1_5"></i> Allergies
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="labs-tab" data-bs-toggle="tab" data-bs-target="#labs" type="button" role="tab" aria-controls="labs" aria-selected="false">
                            <i class="icon-base ti tabler-flask icon-sm me-1_5"></i> Labs
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="investigations-tab" data-bs-toggle="tab" data-bs-target="#investigations" type="button" role="tab" aria-controls="investigations" aria-selected="false">
                            <i class="icon-base ti tabler-microscope icon-sm me-1_5"></i> Investigations
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="diagnoses-tab" data-bs-toggle="tab" data-bs-target="#diagnoses" type="button" role="tab" aria-controls="diagnoses" aria-selected="false">
                            <i class="icon-base ti tabler-stethoscope icon-sm me-1_5"></i> Diagnoses
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="pharmacy-tab" data-bs-toggle="tab" data-bs-target="#pharmacy" type="button" role="tab" aria-controls="pharmacy" aria-selected="false">
                            <i class="icon-base ti tabler-pill icon-sm me-1_5"></i> Pharmacy
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="bills-tab" data-bs-toggle="tab" data-bs-target="#bills" type="button" role="tab" aria-controls="bills" aria-selected="false">
                            <i class="icon-base ti tabler-receipt icon-sm me-1_5"></i> Bills
                        </button>
                    </li>
                </ul>
                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Procedure Checklist Tab -->
                    <div class="tab-pane fade show active" id="checklist" role="tabpanel" aria-labelledby="checklist-tab">
                        <livewire:procedures.checklist :procedureOrder="$procedureOrder" />
                    </div>

                    <!-- Nursing Tasks Tab -->
                    <div class="tab-pane fade" id="nursing-tasks" role="tabpanel" aria-labelledby="nursing-tasks-tab">
                        <livewire:procedures.nursing-tasks :procedureOrder="$procedureOrder" />
                    </div>

                    <!-- Procedure Notes Tab -->
                    <div class="tab-pane fade" id="nursing-notes" role="tabpanel" aria-labelledby="nursing-notes-tab">
                        <livewire:procedures.notes :procedureOrder="$procedureOrder" />
                    </div>
                    
                    <!-- Consumables Tab -->
                    <div class="tab-pane fade" id="consumables" role="tabpanel" aria-labelledby="consumables-tab">
                        <livewire:procedures.consumables :procedureOrder="$procedureOrder" />
                    </div>
                    
                    <!-- Consent Form Tab -->
                    <div class="tab-pane fade" id="consent" role="tabpanel" aria-labelledby="consent-tab">
                        <livewire:procedures.consent-form :procedureOrder="$procedureOrder" />
                    </div>
        <!-- Overview Tab -->
        <div class="tab-pane fade" id="overview" role="tabpanel" aria-labelledby="overview-tab">
            <div class="row">
                <div class="col-xl-6 col-lg-6 col-md-6">
                    <!-- About User -->
                    <div class="card mb-6">
                        <div class="card-body">
                            <p class="card-text text-uppercase text-body-secondary small mb-0">About</p>
                            <ul class="list-unstyled my-3 py-1">
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-user icon-lg"></i><span class="fw-medium mx-2">Full Name:</span> <span>{{ $patient->user->FullName() }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-gender-male icon-lg"></i><span class="fw-medium mx-2">Gender:</span> <span>{{ $patient->gender }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-calendar icon-lg"></i><span class="fw-medium mx-2">Age:</span> <span>{{ $patient->getAge() }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-heart icon-lg"></i><span class="fw-medium mx-2">Marital Status:</span> <span>{{ $patient->marital_status }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-crown icon-lg"></i><span class="fw-medium mx-2">Religion:</span> <span>{{ $patient->religion?->name ?? 'N/A' }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-2">
                                    <i class="icon-base ti tabler-briefcase icon-lg"></i><span class="fw-medium mx-2">Occupation:</span> <span>{{ $patient->occupation ?? 'N/A' }}</span>
                                </li>
                            </ul>
                            <p class="card-text text-uppercase text-body-secondary small mb-0">Contacts</p>
                            <ul class="list-unstyled my-3 py-1">
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-phone-call icon-lg"></i><span class="fw-medium mx-2">Contact:</span> <span>{{ $patient->phone }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-mail icon-lg"></i><span class="fw-medium mx-2">Email:</span> <span>{{ $patient->user->email }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-home icon-lg"></i><span class="fw-medium mx-2">Address:</span> <span>{{ $patient->residential_address }}</span>
                                </li>
                            </ul>
                            <p class="card-text text-uppercase text-body-secondary small mb-0">Insurance (HMO)</p>
                            <ul class="list-unstyled mb-0 mt-3 pt-1">
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-shield-check icon-lg"></i><span class="fw-medium mx-2">Provider:</span> <span>{{ $patient->hmo?->name ?? 'None' }}</span>
                                </li>
                                @if($patient->hmo_id)
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-id icon-lg"></i><span class="fw-medium mx-2">Principal ID:</span> <span>{{ $patient->principal_id }}</span>
                                </li>
                                <li class="d-flex align-items-center mb-2">
                                    <i class="icon-base ti tabler-users icon-lg"></i><span class="fw-medium mx-2">Relation:</span> <span>{{ $patient->dependent }}</span>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                    <!--/ About User -->
                </div>
                <div class="col-xl-6 col-lg-6 col-md-6">
                    <!-- Next of Kin -->
                    <div class="card mb-6">
                        <div class="card-header align-items-center">
                            <h5 class="card-action-title mb-0">
                                <i class="icon-base ti tabler-users icon-lg me-4"></i>Next of Kin Information
                            </h5>
                        </div>
                        <div class="card-body pt-3">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label text-muted small text-uppercase">Name</label>
                                    <p class="fw-bold mb-0">{{ $patient->next_of_kin_name }}</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label text-muted small text-uppercase">Relationship</label>
                                    <p class="fw-bold mb-0">{{ $patient->next_of_kin_relationship }}</p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label text-muted small text-uppercase">Phone</label>
                                    <p class="fw-bold mb-0">{{ $patient->next_of_kin_phone }}</p>
                                </div>
                                <div class="col-md-12 mb-3">
                                    <label class="form-label text-muted small text-uppercase">Address</label>
                                    <p class="fw-bold mb-0">{{ $patient->next_of_kin_address }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /Next of Kin -->

                    <!-- Activity Timeline -->
                    <div class="card card-action mb-6">
                        <div class="card-header align-items-center">
                            <h5 class="card-action-title mb-0">
                                <i class="icon-base ti tabler-chart-bar-popular icon-lg me-4"></i>Activity Timeline
                            </h5>
                        </div>
                        <div class="card-body pt-3">
                            <ul class="timeline mb-0">
                                @forelse($patient->checkIns()->latest()->take(5)->get() as $checkIn)
                                <li class="timeline-item timeline-item-transparent {{ $loop->last ? 'border-transparent' : '' }}">
                                    <span class="timeline-point timeline-point-primary"></span>
                                    <div class="timeline-event">
                                        <div class="timeline-header mb-1">
                                            <h6 class="mb-0">Visit / Attendance</h6>
                                            <small class="text-body-secondary">{{ $checkIn->created_at->diffForHumans() }}</small>
                                        </div>
                                        <p class="mb-2">Patient checked in for consultation/procedure.</p>
                                    </div>
                                </li>
                                @empty
                                <li class="timeline-item timeline-item-transparent border-transparent">
                                    <span class="timeline-point timeline-point-secondary"></span>
                                    <div class="timeline-event">
                                        <p class="mb-0 text-muted">No recent activities found.</p>
                                    </div>
                                </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                    <!--/ Activity Timeline -->
                </div>
            </div>
        </div>
        <!-- /Overview Tab -->

        <!-- History Tab -->
        <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Visit History</h5>
                </div>
                <div class="card-body">
                    <livewire:visit-history :patient="$patient" />
                </div>
            </div>
        </div>
        <!-- /History Tab -->

        <!-- Vitals Tab -->
        <div class="tab-pane fade" id="vitals" role="tabpanel" aria-labelledby="vitals-tab">
           <livewire:patient-vitals :patient="$patient" />
        </div>
        <!-- /Vitals Tab -->

        <!-- Allergies Tab -->
        <div class="tab-pane fade" id="allergies" role="tabpanel" aria-labelledby="allergies-tab">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Allergies</h5>
                    <button type="button" 
                        class="btn btn-sm btn-primary" 
                        data-bs-toggle="modal" 
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.allergies.create', $patient->id) }}">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Allergy
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Allergy</th>
                                    <th>Reaction</th>
                                    <th>Severity</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($patient->allergies as $allergy)
                                <tr>
                                    <td>{{ $allergy->allergy_name }}</td>
                                    <td>{{ $allergy->reaction }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $allergy->severity == 'severe' ? 'danger' : ($allergy->severity == 'moderate' ? 'warning' : 'info') }}">
                                            {{ ucfirst($allergy->severity) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-inline-block">
                                            <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-end m-0">
                                                <a href="javascript:;" 
                                                    class="dropdown-item" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#global-modal"
                                                    data-url="{{ route('app.allergies.edit', $allergy->id) }}">
                                                    <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                                </a>
                                                <form action="{{ route('app.allergies.destroy', $allergy->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this allergy?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">No allergies recorded.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Allergies Tab -->

        <!-- Labs Tab -->
        <div class="tab-pane fade" id="labs" role="tabpanel" aria-labelledby="labs-tab">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Lab Requests</h5>
                    <button type="button" 
                        class="btn btn-sm btn-primary" 
                        data-bs-toggle="modal" 
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.lab-requests.create', $patient->id) }}">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Lab Request
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Test</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Requested By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $labRequests = \App\Models\LabRequest::where('patient_id', $patient->id)->latest()->get();
                                @endphp
                                @forelse($labRequests as $request)
                                <tr>
                                    <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                                    <td>{{ $request->test->name }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $request->priority == 'Emergency' ? 'danger' : ($request->priority == 'Urgent' ? 'warning' : 'primary') }}">
                                            {{ $request->priority }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-label-{{ $request->status == 'Completed' ? 'success' : ($request->status == 'Processing' ? 'info' : 'secondary') }}">
                                            {{ $request->status }}
                                        </span>
                                    </td>
                                    <td>{{ $request->user->firstname . ' ' . $request->user->lastname ?? 'System' }}</td>
                                    <td>
                                        <div class="d-inline-block">
                                            <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-end m-0">
                                                <a href="{{ route('app.lab-requests.show', $request->id) }}" class="dropdown-item">
                                                    <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                                </a>
                                                <a href="{{ route('app.lab-requests.edit', $request->id) }}" class="dropdown-item">
                                                    <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                                </a>
                                                <form action="{{ route('app.lab-requests.destroy', $request->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this request?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">No lab requests found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Labs Tab -->

        <!-- Investigations Tab -->
        <div class="tab-pane fade" id="investigations" role="tabpanel" aria-labelledby="investigations-tab">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Radiology Requests</h5>
                    <button type="button" 
                        class="btn btn-sm btn-primary" 
                        data-bs-toggle="modal" 
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.radiology-requests.create', $patient->id) }}">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Radiology Request
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Test</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Requested By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $radiologyRequests = \App\Models\RadiologyRequest::where('patient_id', $patient->id)->latest()->get();
                                @endphp
                                @forelse($radiologyRequests as $request)
                                <tr>
                                    <td>{{ $request->created_at->format('d M Y H:i') }}</td>
                                    <td>{{ $request->test->name }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $request->priority == 'Emergency' ? 'danger' : ($request->priority == 'Urgent' ? 'warning' : 'primary') }}">
                                            {{ $request->priority }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-label-{{ $request->status == 'Completed' ? 'success' : ($request->status == 'Processing' ? 'info' : 'secondary') }}">
                                            {{ $request->status }}
                                        </span>
                                    </td>
                                    <td>{{ $request->user->firstname . ' ' . $request->user->lastname ?? 'System' }}</td>
                                    <td>
                                        <div class="d-inline-block">
                                            <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-end m-0">
                                                <a href="{{ route('app.radiology-requests.show', $request->id) }}" class="dropdown-item">
                                                    <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                                </a>
                                                <a href="{{ route('app.radiology-requests.edit', $request->id) }}" class="dropdown-item">
                                                    <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                                </a>
                                                <form action="{{ route('app.radiology-requests.destroy', $request->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this request?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">No radiology requests found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Investigations Tab -->

        <!-- Diagnoses Tab -->
        <div class="tab-pane fade" id="diagnoses" role="tabpanel" aria-labelledby="diagnoses-tab">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Diagnoses</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Diagnosis</th>
                                    <th>Type</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($patient->diagnoses as $diagnosis)
                                <tr>
                                    <td>{{ $diagnosis->created_at->format('d M Y') }}</td>
                                    <td>{{ $diagnosis->diagnosis_name }}</td>
                                    <td>
                                        <span class="badge bg-label-{{ $diagnosis->diagnosis_type == 'final' ? 'success' : 'primary' }}">
                                            {{ ucfirst($diagnosis->diagnosis_type) }}
                                        </span>
                                    </td>
                                    <td>{{ $diagnosis->notes }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-5">No clinical diagnoses recorded.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Diagnoses Tab -->

        <!-- Pharmacy Tab -->
        <div class="tab-pane fade" id="pharmacy" role="tabpanel" aria-labelledby="pharmacy-tab">
            <div class="card mb-6">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Pharmacy Requests (Orders)</h5>
                    <button type="button" 
                        class="btn btn-sm btn-primary" 
                        data-bs-toggle="modal" 
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.drug-requests.create', $patient->id) }}">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Drug Request
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Drug</th>
                                    <th>Qty</th>
                                    <th>Dosage</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $drugRequests = \App\Models\DrugRequest::where('patient_id', $patient->id)
                                        ->orderBy('created_at', 'desc')
                                        ->orderBy('bill_ref')
                                        ->get();
                                    $lastRef = null;
                                @endphp
                                @forelse($drugRequests as $request)
                                    @if($lastRef !== $request->bill_ref)
                                    <tr class="table-light">
                                        <td></td>
                                        <td colspan="5">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    <i class="icon-base ti tabler-hash icon-xs me-1"></i>
                                                    <span class="fw-bold">Ref: {{ $request->bill_ref }}</span>
                                                    <span class="text-muted ms-2">{{ $request->created_at->format('d M Y H:i') }}</span>
                                                </span>
                                                <div class="d-flex gap-2">
                                                    @php
                                                        $idsInRef = \App\Models\DrugRequest::where('bill_ref', $request->bill_ref)->pluck('id')->toArray();
                                                        $idString = implode(',', $idsInRef);
                                                    @endphp
                                                    <a href="{{ route('app.drug-requests.print', $request->id) }}?by_ref=1&items={{ $idString }}" target="_blank" class="btn btn-xs btn-label-primary">
                                                        <i class="icon-base ti tabler-printer icon-xs me-1"></i> Print Group
                                                    </a>
                                                    <a href="javascript:void(0)" 
                                                        class="btn btn-xs btn-label-info"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#global-modal" 
                                                        data-url="{{ route('app.drug-requests.show', $request->id) }}?by_ref=1&items={{ $idString }}">
                                                        <i class="icon-base ti tabler-eye icon-xs me-1"></i> View Group
                                                    </a>
                                                    <a href="javascript:void(0)" 
                                                        class="btn btn-xs btn-label-success"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#global-modal" 
                                                        data-url="{{ route('app.drug-requests.fill', $request->id) }}?by_ref=1&items={{ $idString }}">
                                                        <i class="icon-base ti tabler-pill icon-xs me-1"></i> Fill Group
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @php $lastRef = $request->bill_ref; @endphp
                                    @endif
                                    <tr>
                                        <td>
                                            <span class="text-muted ms-3">└</span>
                                        </td>
                                        <td>
                                            @if($request->generic)
                                                {{ $request->generic->name }}
                                            @elseif($request->drug)
                                                {{ $request->drug->name }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>{{ $request->quantity }}</td>
                                        <td>{{ $request->dosage }} {{ $request->frequency }}</td>
                                        <td>
                                            <span class="badge bg-label-{{ $request->status == 'dispensed' ? 'success' : ($request->status == 'cancelled' ? 'danger' : 'warning') }}">
                                                {{ ucfirst($request->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-inline-block">
                                                <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-end m-0">
                                                    <form action="{{ route('app.drug-requests.destroy', $request->id) }}" method="POST" class="delete-drug-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button" class="dropdown-item text-danger confirm-delete-drug">
                                                            <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete Item
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">No pharmacy requests found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Pharmacy Tab -->

        <!-- Consumables Tab -->
        <div class="tab-pane fade" id="consumables" role="tabpanel" aria-labelledby="consumables-tab">
            <div class="card mb-6">
                 <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Consumable Requests</h5>
                     <a href="{{ route('app.consumable-requests.create', $patient->id) }}" class="btn btn-sm btn-primary">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Request
                    </a>
                </div>
                <div class="card-body">
                    <livewire:consumable-requests :patientId="$patient->id" />
                </div>
            </div>
        </div>
        <!-- /Consumables Tab -->

                </div>
                <!-- /Tab Content -->
            </div>
        </div>
    </div>
<!-- / Content -->
@endsection
@push('scripts')
<script>
    $(document).ready(function() {
        $('#record-vitals').click(function() {
            $('#global-modal').modal('show');
        });

        // Drug request delete confirmation
        $(document).on('click', '.confirm-delete-drug', function(e) {
            e.preventDefault();
            let form = $(this).closest('.delete-drug-form');
            
            Swal.fire({
                title: 'Delete Drug Request?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-danger me-1',
                    cancelButton: 'btn btn-label-secondary'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    // Show success message after deletion
    @if(session('drug_request_deleted'))
    Swal.fire({
        title: 'Deleted!',
        text: 'Drug request has been deleted successfully.',
        icon: 'success',
        timer: 3000,
        showConfirmButton: false,
    });
    @endif
</script>
@endpush
