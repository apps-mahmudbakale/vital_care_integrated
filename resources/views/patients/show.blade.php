@extends('layouts.app')

@section('title', 'Patient Profile - ' . $patient->user->FullName())

@section('content')
<!-- Content -->
<div class="container-xxl flex-grow-1 container-p-y">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible mb-4" role="alert">
        <i class="ti tabler-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif
    <!-- Header -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-6">
                <div class="user-profile-header-banner" style="background-color: #0D9394; height: 150px;">
                </div>
                <div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-5">
                    <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image" class="d-block h-auto ms-0 ms-sm-6 rounded-circle user-profile-img" style="width: 120px; border: 5px solid #fff;" />
                    </div>
                    <div class="flex-grow-1 mt-3 mt-lg-5">
                        <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
                            <div class="user-profile-info">
                                <h4 class="mb-2 mt-lg-6">{{ $patient->user->FullName() }}</h4>
                                <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 my-2">
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-gender-female icon-lg"></i><span class="fw-medium">{{ $patient->gender }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-id-badge icon-lg"></i><span class="fw-medium">{{ app(App\Settings\SystemSettings::class)->hospital_number_prefix ?: 'EMR' }}{{ $patient->hospital_no }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-map-pin icon-lg"></i><span class="fw-medium">{{ $patient->state_of_residence }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-calendar icon-lg"></i><span class="fw-medium"> Joined {{ $patient->created_at->format('M Y') }}</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                <div class="dropdown">
                                    <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" type="button" id="patientActions" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                        <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="patientActions">
                                        <a class="dropdown-item" href="{{ route('app.patients.edit', $patient->id) }}">
                                            <i class="icon-base ti tabler-edit icon-xs me-2"></i>Edit Patient
                                        </a>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            data-bs-toggle="modal"
                                            data-bs-target="#global-modal"
                                            data-url="{{ route('app.appointments.create.patient', $patient->id) }}">
                                            <i class="icon-base ti tabler-calendar-plus icon-xs me-2"></i>Schedule Appointment
                                        </a>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            data-bs-toggle="modal"
                                            data-bs-target="#global-modal"
                                            data-url="{{ route('app.admissions.create', $patient->id) }}">
                                            <i class="icon-base ti tabler-bed icon-xs me-2"></i>Add Admission
                                        </a>
                                        <a class="dropdown-item" href="javascript:void(0)"
                                            data-bs-toggle="modal"
                                            data-bs-target="#global-modal"
                                            data-url="{{ route('app.procedure-orders.create', $patient->id) }}">
                                            <i class="icon-base ti tabler-briefcase icon-xs me-2"></i>Schedule Procedure
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item text-primary" href="javascript:void(0)">
                                            <i class="icon-base ti tabler-user-check icon-xs me-2"></i>Checked In
                                        </a>
                                        @can('delete-patients')
                                        <div class="dropdown-divider"></div>
                                        <form id="delete-patient-form" method="POST" action="{{ route('app.patients.destroy', $patient->id) }}" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <a class="dropdown-item text-danger" href="javascript:void(0)" id="delete-patient-link">
                                            <i class="icon-base ti tabler-trash icon-xs me-2"></i>Delete Profile
                                        </a>
                                        @endcan
                                    </div>
                                </div>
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
                    <div class="d-flex gap-2 mt-3">
                        <button type="button" class="btn btn-xs btn-label-primary" data-bs-toggle="modal" data-bs-target="#fundWalletModal">
                            <i class="icon-base ti tabler-plus icon-xs me-1"></i> Fund
                        </button>
                        <a href="{{ route('app.patients.wallet.transactions', $patient->id) }}" class="btn btn-xs btn-label-secondary">
                            <i class="icon-base ti tabler-list icon-xs me-1"></i> History
                        </a>
                    </div>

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
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="icon-base ti tabler-credit-card icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($credit_limit, 2) }}</h4>
                    </div>
                    <p class="mb-0">Credit Limit</p>
                    @if($credit_limit > 0)
                        <small class="text-muted d-block mt-1">Used: ₦{{ number_format($credit_used, 2) }}</small>
                        @if($patient->wallet?->credit_expires_at)
                            <small class="{{ $patient->wallet->credit_expires_at->isPast() ? 'text-danger' : 'text-muted' }} d-block">
                                {{ $patient->wallet->credit_expires_at->isPast() ? 'Expired' : 'Expires' }}:
                                {{ $patient->wallet->credit_expires_at->format('d M Y') }}
                            </small>
                        @endif
                    @endif
                    <div class="d-flex gap-1 mt-3 flex-wrap">
                        <button type="button" class="btn btn-xs btn-label-warning" data-bs-toggle="modal" data-bs-target="#setCreditLimitModal">
                            <i class="icon-base ti tabler-adjustments icon-xs me-1"></i> Set Limit
                        </button>
                        @if($credit_used > 0)
                        <button type="button" class="btn btn-xs btn-label-success" data-bs-toggle="modal" data-bs-target="#settleCreditModal">
                            <i class="icon-base ti tabler-cash icon-xs me-1"></i> Settle
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-2">
                        <div class="avatar me-4">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="icon-base ti tabler-package icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">None</h4>
                    </div>
                    <p class="mb-0">Package Subscription</p>
                    <a href="javascript:void(0)" class="btn btn-xs btn-label-success mt-3">
                        <i class="icon-base ti tabler-settings icon-xs me-1"></i> Manage
                    </a>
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
                        <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="true">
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
                        <button class="nav-link" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab" aria-controls="documents" aria-selected="false">
                            <i class="icon-base ti tabler-file-text icon-sm me-1_5"></i> Documents
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="bills-tab" data-bs-toggle="tab" data-bs-target="#bills" type="button" role="tab" aria-controls="bills" aria-selected="false">
                            <i class="icon-base ti tabler-receipt icon-sm me-1_5"></i> Bills
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" id="procedures-tab" data-bs-toggle="tab" data-bs-target="#procedures" type="button" role="tab" aria-controls="procedures" aria-selected="false">
                            <i class="icon-base ti tabler-briefcase icon-sm me-1_5"></i> Procedures
                        </button>
                    </li>
                    @if(app(App\Settings\SystemSettings::class)->show_ophthalmology)
                    <li class="nav-item">
                        <button class="nav-link" id="ophthalmology-tab" data-bs-toggle="tab" data-bs-target="#ophthalmology" type="button" role="tab" aria-controls="ophthalmology" aria-selected="false">
                            <i class="icon-base ti tabler-eye icon-sm me-1_5"></i> Ophthalmology
                        </button>
                    </li>
                    @endif
                    @if(app(App\Settings\SystemSettings::class)->show_opticals)
                    {{-- VA, Refractions, IOP tabs removed --}}
                    @endif
                </ul>
                <!-- Tab Content -->
                <div class="tab-content">
        <!-- Overview Tab -->
        <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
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
                                @if($patient->member_no)
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-certificate icon-lg"></i><span class="fw-medium mx-2">Member No:</span> <span>{{ $patient->member_no }}</span>
                                </li>
                                @endif
                                <li class="d-flex align-items-center mb-4">
                                    <i class="icon-base ti tabler-calendar-event icon-lg"></i><span class="fw-medium mx-2">Plan Valid:</span>
                                    <span>
                                        {{ $patient->plan_valid_from?->format('d M Y') ?? '—' }}
                                        &rarr;
                                        {{ $patient->plan_valid_to?->format('d M Y') ?? 'No expiry' }}
                                    </span>
                                </li>
                                @if($patient->plan_valid_to && $patient->plan_valid_to->endOfDay()->isPast())
                                <li class="d-flex align-items-center mb-4">
                                    <span class="badge bg-label-danger">Plan expired — patient billed as self-pay</span>
                                </li>
                                @endif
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
                    @can('chart-patients')
                    <button type="button"
                        class="btn btn-sm btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.allergies.create', $patient->id) }}">
                        <i class="icon-base ti tabler-plus icon-md"></i> New Allergy
                    </button>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover border-top">
                            <thead>
                                <tr>
                                    <th>Allergy</th>
                                    <th>Reaction</th>
                                    <th>Severity</th>
                                    @can('chart-patients')
                                    <th>Actions</th>
                                    @endcan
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
                                    @can('chart-patients')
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
                                    @endcan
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
            @php
                $labRequests = \App\Models\LabRequest::with(['test', 'user', 'result'])
                    ->where('patient_id', $patient->id)
                    ->latest()
                    ->get();
            @endphp

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Lab Requests <span class="badge bg-label-secondary ms-2">{{ $labRequests->count() }}</span></h5>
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
                            <th>Test</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Requested By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($labRequests as $labReq)
                        @php
                            $hasResult = $labReq->result && $labReq->result->is_approved;
                            $statusColor = $labReq->status == 'Completed' ? 'success' : ($labReq->status == 'Processing' ? 'info' : 'secondary');
                            $priorityColor = $labReq->priority == 'Emergency' ? 'danger' : ($labReq->priority == 'Urgent' ? 'warning' : 'primary');
                        @endphp
                        <tr>
                            <td>
                                <span class="fw-medium">{{ $labReq->test?->name ?? 'Unknown Test' }}</span>
                                @if($hasResult)
                                    <span class="badge bg-label-success ms-1"><i class="ti tabler-check icon-xs me-1"></i>Result Ready</span>
                                @endif
                            </td>
                            <td><span class="badge bg-label-{{ $statusColor }}">{{ $labReq->status }}</span></td>
                            <td><span class="badge bg-label-{{ $priorityColor }}">{{ $labReq->priority }}</span></td>
                            <td>{{ $labReq->user?->firstname }} {{ $labReq->user?->lastname }}</td>
                            <td>{{ $labReq->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <div class="d-inline-block">
                                    <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                        <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end m-0">
                                        <a href="javascript:;"
                                            class="dropdown-item"
                                            data-bs-toggle="modal"
                                            data-bs-target="#lab-detail-modal"
                                            data-lab-id="{{ $labReq->id }}"
                                            data-has-result="{{ $hasResult ? '1' : '0' }}">
                                            <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                        </a>
                                        @if($hasResult)
                                        <a href="{{ route('app.lab-requests.print', $labReq->id) }}"
                                            target="_blank"
                                            class="dropdown-item">
                                            <i class="icon-base ti tabler-printer icon-xs me-2"></i> Print
                                        </a>
                                        @endif
                                        @can('delete-laboratory')
                                        <form action="{{ route('app.lab-requests.destroy', $labReq->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this lab request?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="icon-base ti tabler-trash icon-xs me-2"></i> Delete
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="ti tabler-flask-off icon-xl text-muted mb-3 d-block" style="font-size: 3rem;"></i>
                                <p class="text-muted mb-0">No lab requests found for this patient.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </div>
            </div>
        </div>
        <!-- /Labs Tab -->

        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const labModal = document.getElementById('lab-detail-modal');
            if (!labModal) return;

            let pendingLabId = null;

            // Capture lab ID when dropdown item is clicked
            document.addEventListener('click', function (e) {
                const item = e.target.closest('[data-lab-id]');
                if (item) pendingLabId = item.getAttribute('data-lab-id');
            });

            labModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                const labId = btn ? btn.getAttribute('data-lab-id') : pendingLabId;
                const modalBody = document.getElementById('lab-detail-modal-body');

                if (!labId) return;

                modalBody.innerHTML = '<div class="modal-body text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';

                const url = '{{ url('app/lab-requests') }}/' + labId;
                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(res => res.text())
                .then(html => { modalBody.innerHTML = html; })
                .catch(() => {
                    modalBody.innerHTML = '<div class="modal-body text-center py-4 text-danger">Failed to load details.</div>';
                });
            });

            labModal.addEventListener('hidden.bs.modal', function () {
                pendingLabId = null;
                document.getElementById('lab-detail-modal-body').innerHTML =
                    '<div class="modal-body text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
            });
        });
        </script>
        @endpush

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
                                    $radiologyRequests = \App\Models\RadiologyRequest::with(['result'])->where('patient_id', $patient->id)->latest()->get();
                                @endphp
                                @forelse($radiologyRequests as $request)
                                @php $hasRadResult = $request->result && $request->result->is_approved; @endphp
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
                                                <a href="javascript:;"
                                                    class="dropdown-item"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#radiology-detail-modal"
                                                    data-radiology-id="{{ $request->id }}">
                                                    <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                                </a>
                                                @if($hasRadResult)
                                                <a href="{{ route('app.radiology-requests.print', $request->id) }}"
                                                    target="_blank"
                                                    class="dropdown-item">
                                                    <i class="icon-base ti tabler-printer icon-xs me-2"></i> Print
                                                </a>
                                                @endif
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
                                            <span class="badge bg-label-{{ $request->status == 'done' ? 'success' : ($request->status == 'packaged' ? 'info' : ($request->status == 'cancelled' ? 'danger' : 'warning')) }}">
                                                {{ ucfirst($request->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-inline-block">
                                                <a href="javascript:;" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                                    <i class="icon-base ti tabler-dots-vertical icon-md"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-end m-0">
                                                    <a href="javascript:void(0)"
                                                        class="dropdown-item"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#global-modal"
                                                        data-url="{{ route('app.drug-requests.show', $request->id) }}">
                                                        <i class="icon-base ti tabler-eye icon-xs me-2"></i> View
                                                    </a>
                                                    <a href="{{ route('app.drug-requests.print', $request->id) }}" target="_blank" class="dropdown-item">
                                                        <i class="icon-base ti tabler-printer icon-xs me-2"></i> Print
                                                    </a>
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

        <!-- Consumables and Antenatal tabs removed -->



        <!-- Documents Tab -->
        <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab">
            <livewire:patient-documents :patient="$patient" />
        </div>
        <!-- /Documents Tab -->

        <!-- Bills Tab -->
        <div class="tab-pane fade" id="bills" role="tabpanel" aria-labelledby="bills-tab">
            <div class="card">
                @include('insurance.partials.patient-bills', ['billings' => $bills['billings'], 'billActions' => $bills['billActions']])
                @if(request()->hasAny(['plan_id', 'category', 'status', 'start', 'stop']))
                    <div class="card-footer py-2">
                        <a href="{{ route('app.patients.show', $patient) }}#bills" class="small">
                            <i class="ti tabler-x me-1"></i> Clear bill filters
                        </a>
                    </div>
                @endif
            </div>
        </div>
        <!-- /Bills Tab -->

        <!-- Procedures Tab -->
        <div class="tab-pane fade" id="procedures" role="tabpanel" aria-labelledby="procedures-tab">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Procedure History</h5>
                    <a href="javascript:void(0)"
                        class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#global-modal"
                        data-url="{{ route('app.procedure-orders.create', $patient->id) }}">
                        <i class="ti tabler-plus me-1"></i> New Procedure
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Procedure</th>
                                    <th>Status</th>
                                    <th>Requested By</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0">
                                @php
                                    $patientProcedures = \App\Models\ProcedureOrder::where('patient_id', $patient->id)->with(['procedure', 'user'])->latest()->get();
                                @endphp
                                @forelse($patientProcedures as $order)
                                <tr>
                                    <td>{{ $order->created_at->format('d M Y') }}</td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-medium">{{ $order->procedure->name }}</span>
                                            <small class="text-muted">{{ $order->procedure->category->name ?? '' }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        @if($order->status == 'pending')
                                            <span class="badge bg-label-warning">Pending</span>
                                        @elseif($order->status == 'in_progress')
                                            <span class="badge bg-label-info">In Progress</span>
                                        @elseif($order->status == 'completed')
                                            <span class="badge bg-label-success">Completed</span>
                                        @elseif($order->status == 'cancelled')
                                            <span class="badge bg-label-danger">Cancelled</span>
                                        @endif
                                    </td>
                                    <td>{{ $order->user->name }}</td>
                                    <td>
                                        <a href="{{ route('app.procedure-orders.show', $order->id) }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="View Profile">
                                            <i class="ti tabler-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted mb-2">No procedure records found.</div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- /Procedures Tab -->

        <!-- Ophthalmology Tab -->
        @if(app(App\Settings\SystemSettings::class)->show_ophthalmology)
        <div class="tab-pane fade" id="ophthalmology" role="tabpanel" aria-labelledby="ophthalmology-tab">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Ophthalmology Records</h5>
                    @canany(['request-optometry', 'create-ophthalmology'])
                    <form method="POST" action="{{ route('app.ophthalmology.optometry-request.store', $patient) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="ti tabler-plus me-1"></i> New Optical Exam
                        </button>
                    </form>
                    @endcanany
                </div>
                <div class="card-body">
                    @canany(['request-optometry', 'create-ophthalmology', 'read-ophthalmology'])
                    @php
                        $optometryRequests = \App\Models\OptometryRequest::where('patient_id', $patient->id)
                            ->with(['requester', 'exam', 'billing'])->latest()->get();
                    @endphp
                    <h6 class="mb-3">Optical Exam Requests</h6>
                    <div class="table-responsive text-nowrap mb-4">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date Requested</th>
                                    <th>Requested By</th>
                                    <th>Fee</th>
                                    <th>Status</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0">
                                @forelse($optometryRequests as $req)
                                @php $reqBilling = $req->billing; @endphp
                                <tr>
                                    <td>{{ $req->created_at->format('d M Y H:i') }}</td>
                                    <td>{{ $req->requester?->FullName() ?? '—' }}</td>
                                    <td>
                                        @if($reqBilling)
                                            ₦{{ number_format((float) ($reqBilling->payable_amount ?? $reqBilling->amount), 2) }}
                                            <span class="badge bg-label-{{ $reqBilling->isSettled() ? 'success' : 'warning' }} ms-1">
                                                {{ $reqBilling->isSettled() ? 'Paid' : 'Unpaid' }}
                                            </span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($req->isCompleted())
                                            <span class="badge bg-label-success">Completed</span>
                                        @elseif($req->status === 'cancelled')
                                            <span class="badge bg-label-danger">Cancelled</span>
                                        @else
                                            <span class="badge bg-label-warning">Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="dropdown">
                                            <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Request actions">
                                                <i class="ti tabler-dots-vertical"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                @if($req->isPending())
                                                    @can('create-ophthalmology')
                                                    @php $examLocked = $reqBilling && ! $reqBilling->isSettled(); @endphp
                                                    @if($examLocked)
                                                        <span class="dropdown-item disabled">
                                                            <i class="ti tabler-lock me-1"></i> Take Exam
                                                        </span>
                                                    @else
                                                        <a class="dropdown-item" href="{{ route('app.ophthalmology.optometry-request.exam', $req) }}">
                                                            <i class="ti tabler-stethoscope me-1"></i> Take Exam
                                                        </a>
                                                    @endif
                                                    @endcan
                                                    @if($reqBilling && ! $reqBilling->isSettled())
                                                        <a class="dropdown-item" href="javascript:void(0);"
                                                           data-url="{{ route('app.billing.payment_form', $reqBilling->bill_ref) }}"
                                                           data-bs-toggle="modal" data-bs-target="#global-modal">
                                                            <i class="ti tabler-credit-card me-1"></i> Take Payment
                                                        </a>
                                                    @endif
                                                    @canany(['request-optometry', 'create-ophthalmology'])
                                                    <form method="POST" action="{{ route('app.ophthalmology.optometry-request.cancel', $req) }}"
                                                          onsubmit="return confirm('Cancel this optical exam request?');">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="ti tabler-x me-1"></i> Cancel Request
                                                        </button>
                                                    </form>
                                                    @endcanany
                                                @endif
                                                @if($req->isCompleted() && $req->exam)
                                                    @can('read-ophthalmology')
                                                    <a class="dropdown-item" href="{{ route('app.ophthalmology.show', $req->exam) }}">
                                                        <i class="ti tabler-eye me-1"></i> View Exam
                                                    </a>
                                                    <a class="dropdown-item" href="{{ route('app.ophthalmology.show', $req->exam) }}?print=1" target="_blank">
                                                        <i class="ti tabler-printer me-1"></i> Print Exam
                                                    </a>
                                                    @endcan
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        <div class="text-muted small">No optical exam requests yet.</div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <hr>
                    @endcanany
                    @can('read-ophthalmology')
                    <h6 class="mb-3">Ophthalmology Records</h6>
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Visual Acuity</th>
                                    <th>IOP (OD/OS)</th>
                                    <th>Diagnosis</th>
                                    <th>Provider</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody class="table-border-bottom-0">
                                @php
                                    $eyeRecords = \App\Models\OphthalmologyRecord::where('patient_id', $patient->id)->with('user')->latest('visit_date')->latest()->get();
                                @endphp
                                @forelse($eyeRecords as $eyeRecord)
                                <tr>
                                    <td>{{ $eyeRecord->visit_date?->format('d M Y') ?? $eyeRecord->created_at->format('d M Y') }}</td>
                                    <td>
                                        <span class="fw-medium">{{ $eyeRecord->va_od ?? '—' }}</span> /
                                        <span class="fw-medium">{{ $eyeRecord->va_os ?? '—' }}</span>
                                    </td>
                                    <td>{{ $eyeRecord->iop_od ?? '—' }} / {{ $eyeRecord->iop_os ?? '—' }}</td>
                                    <td><small class="text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($eyeRecord->diagnosis ?? ''), 50) ?: '—' }}</small></td>
                                    <td>{{ $eyeRecord->user?->FullName() ?? 'N/A' }}</td>
                                    <td>
                                        <a href="{{ route('app.ophthalmology.show', $eyeRecord->id) }}" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="View">
                                            <i class="ti tabler-eye"></i>
                                        </a>
                                        <a href="{{ route('app.ophthalmology.show', $eyeRecord->id) }}?print=1" target="_blank" class="btn btn-sm btn-icon btn-text-primary rounded-pill" title="Print">
                                            <i class="ti tabler-printer"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-muted mb-2">No ophthalmology records found.</div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @endcan
                </div>
            </div>
        </div>
        @endif
        <!-- /Ophthalmology Tab -->

        @if(app(App\Settings\SystemSettings::class)->show_opticals)
        {{-- VA, Refractions, IOP tab panes removed --}}
        @endif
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
        @can('delete-patients')
        const deletePatientLink = document.getElementById('delete-patient-link');
        if (deletePatientLink) {
            deletePatientLink.addEventListener('click', function (event) {
                event.preventDefault();

                Swal.fire({
                    title: 'Delete patient profile?',
                    text: 'The patient will be removed from the patient list. Medical and billing history will be retained.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Delete Profile',
                    cancelButtonText: 'Cancel',
                    customClass: {
                        confirmButton: 'btn btn-danger me-1',
                        cancelButton: 'btn btn-label-secondary'
                    },
                    buttonsStyling: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete-patient-form').submit();
                    }
                });
            });
        }
        @endcan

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

{{-- Fund Wallet Modal --}}
<div class="modal fade" id="fundWalletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-wallet me-2"></i>Fund Wallet — {{ $patient->user->FullName() }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('app.patients.wallet.fund', $patient->id) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Amount (₦) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control" placeholder="0.00" min="1" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">Select method</option>
                            @foreach($payment_methods as $pm)
                                <option value="{{ $pm->name }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cash Point</label>
                        <select name="cashpoint_id" class="form-select">
                            <option value="">Select cash point</option>
                            @foreach($cash_points as $cp)
                                <option value="{{ $cp->id }}">{{ $cp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-check me-1"></i>Fund Wallet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Set Credit Limit Modal --}}
<div class="modal fade" id="setCreditLimitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-credit-card me-2"></i>Set Credit Limit — {{ $patient->user->FullName() }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('app.patients.wallet.set-limit', $patient->id) }}">
                @csrf
                <div class="modal-body">
                    <p class="text-muted small mb-3">Set the maximum amount this patient can owe on credit. Set to 0 to disable credit.</p>
                    <div class="mb-3">
                        <label class="form-label">Credit Limit (₦) <span class="text-danger">*</span></label>
                        <input type="number" name="credit_limit" class="form-control" placeholder="0.00"
                               min="0" step="0.01" value="{{ $credit_limit }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date <span class="text-muted small">(optional)</span></label>
                        <input type="date" name="credit_expires_at" class="form-control"
                               value="{{ $patient->wallet?->credit_expires_at?->format('Y-m-d') }}"
                               min="{{ now()->addDay()->format('Y-m-d') }}">
                        <small class="text-muted">Leave blank for no expiry.</small>
                    </div>
                    @if($credit_used > 0)
                    <div class="alert alert-warning py-2 small">
                        <i class="ti tabler-alert-triangle me-1"></i>
                        This patient currently has ₦{{ number_format($credit_used, 2) }} in credit used.
                    </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="ti tabler-check me-1"></i>Save Limit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Settle Credit Modal --}}
@if($credit_used > 0)
<div class="modal fade" id="settleCreditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-cash me-2"></i>Settle Credit — {{ $patient->user->FullName() }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('app.patients.wallet.settle-credit', $patient->id) }}">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        Outstanding credit: <strong>₦{{ number_format($credit_used, 2) }}</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount to Settle (₦) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control" placeholder="0.00"
                               min="0.01" step="0.01" max="{{ $credit_used }}" value="{{ $credit_used }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="">Select Method</option>
                            @foreach($payment_methods as $pm)
                            <option value="{{ $pm->name }}">{{ $pm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cash Point</label>
                        <select name="cashpoint_id" class="form-select">
                            <option value="">Select Cash Point</option>
                            @foreach($cash_points as $cp)
                            <option value="{{ $cp->id }}">{{ $cp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional notes">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="ti tabler-check me-1"></i>Settle Credit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif


<!-- Lab Detail Modal (outside tab structure to avoid z-index/backdrop issues) -->
<div class="modal fade" id="lab-detail-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div id="lab-detail-modal-body">
                <div class="modal-body text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Radiology Detail Modal (outside tab structure to avoid z-index/backdrop issues) -->
<div class="modal fade" id="radiology-detail-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div id="radiology-detail-modal-body">
                <div class="modal-body text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radModal = document.getElementById('radiology-detail-modal');
    if (!radModal) return;

    let pendingRadId = null;

    document.addEventListener('click', function (e) {
        const item = e.target.closest('[data-radiology-id]');
        if (item) pendingRadId = item.getAttribute('data-radiology-id');
    });

    radModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const radId = btn ? btn.getAttribute('data-radiology-id') : pendingRadId;
        const modalBody = document.getElementById('radiology-detail-modal-body');

        if (!radId) return;

        modalBody.innerHTML = '<div class="modal-body text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';

        const url = '{{ url('app/radiology-requests') }}/' + radId;
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.text())
        .then(html => { modalBody.innerHTML = html; })
        .catch(() => {
            modalBody.innerHTML = '<div class="modal-body text-center py-4 text-danger">Failed to load details.</div>';
        });
    });

    radModal.addEventListener('hidden.bs.modal', function () {
        pendingRadId = null;
        document.getElementById('radiology-detail-modal-body').innerHTML =
            '<div class="modal-body text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';
    });
});
</script>

{{-- Persistent tab via URL hash + history.pushState --}}
<script>
(function () {
    const TAB_CONTAINER = document.getElementById('profileTabs');
    if (!TAB_CONTAINER) return;

    // Map tab-pane id → Bootstrap tab button
    function getTabButton(hash) {
        const id = (hash || '').replace('#', '');
        return TAB_CONTAINER.querySelector('[data-bs-target="#' + id + '"]');
    }

    // Activate a tab without adding a new history entry
    function activateTab(btn, pushState) {
        if (!btn) return;
        const bsTab = bootstrap.Tab.getOrCreateInstance(btn);
        bsTab.show();
        if (pushState) {
            const target = btn.getAttribute('data-bs-target'); // e.g. "#history"
            history.pushState({ tab: target }, '', target);
        }
    }

    // On page load: restore from URL hash if present
    const initialBtn = getTabButton(window.location.hash);
    if (initialBtn) {
        // Use replaceState so the very first load doesn't add a redundant entry
        activateTab(initialBtn, false);
        history.replaceState({ tab: window.location.hash }, '', window.location.hash);
    } else {
        // No hash — default tab is active; record it so Back works properly
        const activeBtn = TAB_CONTAINER.querySelector('.nav-link.active');
        if (activeBtn) {
            const target = activeBtn.getAttribute('data-bs-target');
            history.replaceState({ tab: target }, '', target);
        }
    }

    // When a tab is clicked: push a new history entry
    TAB_CONTAINER.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-bs-toggle="tab"]');
        if (!btn) return;
        const target = btn.getAttribute('data-bs-target'); // e.g. "#history"
        // Only push if different from current hash
        if (window.location.hash !== target) {
            history.pushState({ tab: target }, '', target);
        }
    });

    // Back / Forward button: re-apply the stored tab
    window.addEventListener('popstate', function (e) {
        const hash = (e.state && e.state.tab) || window.location.hash;
        const btn = getTabButton(hash);
        if (btn) {
            // Show without pushing another history entry
            bootstrap.Tab.getOrCreateInstance(btn).show();
        }
    });
})();
</script>
@endpush
