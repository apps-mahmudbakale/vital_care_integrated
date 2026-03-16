@extends('layouts.app')

@section('title', 'Antenatal Profile')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Profile
        </h4>
        <a href="{{ route('app.antenatal-enrollments.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to List
        </a>
    </div>

    <!-- Header Section (Similar to Admitted Profile) -->
    <div class="row g-6 mb-4">
        <div class="col-xl-4 col-lg-5 col-md-5 order-1 order-md-0">
            <!-- Patient Card -->
            <div class="card mb-6">
                <div class="card-body pt-12">
                    <div class="user-avatar-section">
                        <div class="d-flex align-items-center flex-column">
                            <div class="avatar avatar-xl mb-4">
                                <span class="avatar-initial rounded bg-label-primary"><i class="ti tabler-user ti-lg"></i></span>
                            </div>
                            <div class="user-info text-center">
                                <h5>{{ $patient->FullName() }}</h5>
                                <span class="badge bg-label-secondary text-capitalize">{{ $patient->patient->hospital_no }}</span>
                            </div>
                        </div>
                    </div>
                   
                    <p class="card-text text-uppercase text-body-secondary small mb-4 mt-4">Details</p>
                    <div class="info-container">
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <span class="fw-medium text-heading me-1">Gender:</span>
                                <span>{{ $patient->patient->gender }}</span>
                            </li>
                            <li class="mb-2">
                                <span class="fw-medium text-heading me-1">Age:</span>
                                <span>{{ $patient->patient->getAge() }}</span>
                            </li>
                            <li class="mb-2">
                                <span class="fw-medium text-heading me-1">HMO:</span>
                                <span>{{ $patient->patient->hmo->name ?? 'None' }}</span>
                            </li>
                             <li class="mb-2">
                                <span class="fw-medium text-heading me-1">Wallet Balance:</span>
                                <span class="text-success fw-bold">₦{{ number_format($wallet_balance, 2) }}</span>
                            </li>
                            <li class="mb-2">
                                <span class="fw-medium text-heading me-1">Outstanding Bill:</span>
                                <span class="text-danger fw-bold">₦{{ number_format($outstanding_balance, 2) }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8 col-lg-7 col-md-7 order-0 order-md-1">
             <!-- Enrollment Profile component -->
             @livewire('patients.antenatal-profile', ['patientId' => $patient_record->id])
        </div>
    </div>
</div>
@endsection
