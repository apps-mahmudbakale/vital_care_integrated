@extends('layouts.app')

@section('title', 'Dialysis Session - ' . $patient->user->FullName())

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-6">
                <div class="user-profile-header-banner" style="background-color: #00CFE8; height: 150px;"></div>
                <div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-5">
                    <div class="flex-shrink-0 mt-n2 mx-sm-0 mx-auto">
                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt="user image"
                            class="d-block h-auto ms-0 ms-sm-6 rounded-circle user-profile-img"
                            style="width: 120px; border: 5px solid #fff;" />
                    </div>
                    <div class="flex-grow-1 mt-3 mt-lg-5">
                        <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
                            <div class="user-profile-info">
                                <h4 class="mb-2 mt-lg-6">{{ $patient->user->FullName() }}
                                    <span class="badge {{ $dialysisSession->status_badge }} ms-2">
                                        {{ ucfirst(str_replace('_', ' ', $dialysisSession->status)) }}
                                    </span>
                                </h4>
                                <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 my-2">
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-gender-female icon-lg"></i>
                                        <span class="fw-medium">{{ $patient->gender }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-id-badge icon-lg"></i>
                                        <span class="fw-medium">{{ $patient->hospital_no }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-droplet icon-lg"></i>
                                        <span class="fw-medium">{{ $dialysisSession->dialysis->name }}</span>
                                    </li>
                                    <li class="list-inline-item d-flex gap-2 align-items-center">
                                        <i class="icon-base ti tabler-calendar icon-lg"></i>
                                        <span class="fw-medium">Scheduled {{ $dialysisSession->scheduled_at->format('d M Y H:i') }}</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                <a href="{{ route('app.dialysis.index') }}" class="btn btn-label-secondary">
                                    <i class="icon-base ti tabler-arrow-left icon-xs me-1"></i> Back
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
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
                        <h4 class="mb-0">₦{{ number_format($outstanding_balance, 2) }}</h4>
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
                                <i class="icon-base ti tabler-droplet icon-lg"></i>
                            </span>
                        </div>
                        <h4 class="mb-0">₦{{ number_format($dialysisSession->amount_billed ?? 0, 2) }}</h4>
                    </div>
                    <p class="mb-0">Session Amount</p>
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
                        <h4 class="mb-0">
                            @if($dialysisSession->started_at && $dialysisSession->ended_at)
                                {{ $dialysisSession->started_at->diffForHumans($dialysisSession->ended_at, true) }}
                            @elseif($dialysisSession->started_at)
                                {{ $dialysisSession->started_at->diffForHumans(null, true) }}
                            @else
                                —
                            @endif
                        </h4>
                    </div>
                    <p class="mb-0">Duration</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="row">
        <div class="col-md-12">
            <div class="nav-align-top nav-tabs-shadow mb-6">
                <ul class="nav nav-tabs flex-nowrap" role="tablist" style="overflow-x: auto; overflow-y: hidden;">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#notes" type="button" role="tab">
                            <i class="icon-base ti tabler-notes icon-sm me-1_5"></i> Notes
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                            <i class="icon-base ti tabler-user-check icon-sm me-1_5"></i> Overview
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#vitals" type="button" role="tab">
                            <i class="icon-base ti tabler-activity icon-sm me-1_5"></i> Vital Signs
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#allergies" type="button" role="tab">
                            <i class="icon-base ti tabler-virus icon-sm me-1_5"></i> Allergies
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#labs" type="button" role="tab">
                            <i class="icon-base ti tabler-flask icon-sm me-1_5"></i> Labs
                        </button>
                    </li>
                </ul>
                <div class="tab-content">
                    <!-- Notes Tab -->
                    <div class="tab-pane fade show active" id="notes" role="tabpanel">
                        <livewire:dialysis.notes :dialysisSession="$dialysisSession" />
                    </div>

                    <!-- Overview Tab -->
                    <div class="tab-pane fade" id="overview" role="tabpanel">
                        <div class="row">
                            <div class="col-xl-6">
                                <div class="card mb-6">
                                    <div class="card-body">
                                        <p class="card-text text-uppercase text-body-secondary small mb-0">Session Info</p>
                                        <ul class="list-unstyled my-3 py-1">
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-droplet icon-lg"></i>
                                                <span class="fw-medium mx-2">Type:</span>
                                                <span>{{ $dialysisSession->dialysis->name }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-calendar icon-lg"></i>
                                                <span class="fw-medium mx-2">Scheduled:</span>
                                                <span>{{ $dialysisSession->scheduled_at->format('d M Y H:i') }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-player-play icon-lg"></i>
                                                <span class="fw-medium mx-2">Started:</span>
                                                <span>{{ $dialysisSession->started_at?->format('d M Y H:i') ?? '—' }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-player-stop icon-lg"></i>
                                                <span class="fw-medium mx-2">Ended:</span>
                                                <span>{{ $dialysisSession->ended_at?->format('d M Y H:i') ?? '—' }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-user icon-lg"></i>
                                                <span class="fw-medium mx-2">Assigned To:</span>
                                                <span>{{ $dialysisSession->user->FullName() }}</span>
                                            </li>
                                            @if($dialysisSession->notes)
                                            <li class="d-flex align-items-start mb-4">
                                                <i class="icon-base ti tabler-notes icon-lg mt-1"></i>
                                                <span class="fw-medium mx-2">Notes:</span>
                                                <span>{{ $dialysisSession->notes }}</span>
                                            </li>
                                            @endif
                                        </ul>
                                        <p class="card-text text-uppercase text-body-secondary small mb-0">Patient Info</p>
                                        <ul class="list-unstyled my-3 py-1">
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-user icon-lg"></i>
                                                <span class="fw-medium mx-2">Full Name:</span>
                                                <span>{{ $patient->user->FullName() }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-calendar icon-lg"></i>
                                                <span class="fw-medium mx-2">Age:</span>
                                                <span>{{ $patient->getAge() }}</span>
                                            </li>
                                            <li class="d-flex align-items-center mb-4">
                                                <i class="icon-base ti tabler-phone-call icon-lg"></i>
                                                <span class="fw-medium mx-2">Phone:</span>
                                                <span>{{ $patient->phone }}</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Vitals Tab -->
                    <div class="tab-pane fade" id="vitals" role="tabpanel">
                        <livewire:patient-vitals :patient="$patient" />
                    </div>

                    <!-- Allergies Tab -->
                    <div class="tab-pane fade" id="allergies" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Allergies</h5>
                                <button type="button" class="btn btn-sm btn-primary"
                                    data-bs-toggle="modal" data-bs-target="#global-modal"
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
                                                            <a href="javascript:;" class="dropdown-item"
                                                                data-bs-toggle="modal" data-bs-target="#global-modal"
                                                                data-url="{{ route('app.allergies.edit', $allergy->id) }}">
                                                                <i class="icon-base ti tabler-edit icon-xs me-2"></i> Edit
                                                            </a>
                                                            <form action="{{ route('app.allergies.destroy', $allergy->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this allergy?')">
                                                                @csrf @method('DELETE')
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

                    <!-- Labs Tab -->
                    <div class="tab-pane fade" id="labs" role="tabpanel">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Lab Requests</h5>
                                <a href="{{ route('app.lab-requests.create', $patient->id) }}" class="btn btn-sm btn-primary">
                                    <i class="icon-base ti tabler-plus icon-md"></i> New Lab Request
                                </a>
                            </div>
                            <div class="card-body">
                                <livewire:lab-requests :patient="$patient" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
