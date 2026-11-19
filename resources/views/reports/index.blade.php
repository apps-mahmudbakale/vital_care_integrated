@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Reports & Analytics</h4>
            <p class="text-muted mb-0">View comprehensive reports across all departments</p>
        </div>
    </div>

    <!-- Report Categories -->
    <div class="row g-4">
        <!-- General Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-primary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti tabler-chart-bar icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">General Report</h5>
                            <small class="text-muted">Overall hospital statistics</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        View patient registrations, check-ins, revenue, and overall hospital performance metrics.
                    </p>
                    <a href="{{ route('app.reports.general') }}" class="btn btn-primary w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Radiology Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-scan icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Radiology Report</h5>
                            <small class="text-muted">Imaging department analytics</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Track radiology requests, completed studies, test distribution, and imaging department performance.
                    </p>
                    <a href="{{ route('app.reports.radiology') }}" class="btn btn-info w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Laboratory Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-success">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti tabler-flask icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Laboratory Report</h5>
                            <small class="text-muted">Lab department analytics</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Monitor lab test requests, completed tests, test distribution, and laboratory performance metrics.
                    </p>
                    <a href="{{ route('app.reports.laboratory') }}" class="btn btn-success w-100">
                        <i class="ti ti-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Pharmacy Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti tabler-pill icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Pharmacy Report</h5>
                            <small class="text-muted">Pharmacy department analytics</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        View drug requests, dispensed medications, drug distribution, and pharmacy department statistics.
                    </p>
                    <a href="{{ route('app.reports.pharmacy') }}" class="btn btn-warning w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Billing Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-danger">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-danger">
                                <i class="ti tabler-receipt icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Billing Report</h5>
                            <small class="text-muted">Financial analytics</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Track revenue, payments, outstanding balances, payment methods, and financial performance.
                    </p>
                    <a href="{{ route('app.reports.billing') }}" class="btn btn-danger w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                    <div class="d-flex gap-2 mt-2">
                        <a href="{{ route('app.reports.billing.cancelled') }}" class="btn btn-sm btn-label-danger flex-fill">Cancelled</a>
                        <a href="{{ route('app.reports.billing.enrollees') }}" class="btn btn-sm btn-label-danger flex-fill">Enrollees</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Radiologists Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-secondary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-secondary">
                                <i class="ti tabler-stethoscope icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Radiologists Report</h5>
                            <small class="text-muted">Performance & earnings</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        View radiologist performance, completed reports, earnings tracking, and payment status.
                    </p>
                    <a href="{{ route('app.reports.radiologists') }}" class="btn btn-secondary w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Antenatal Report -->
        @can('read-antenatal')
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-baby-carriage icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Antenatal Report</h5>
                            <small class="text-muted">ANC register &amp; visits</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Antenatal enrollments and visits with package, status and branch filters, plus Excel exports.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="{{ route('app.reports.antenatal') }}" class="btn btn-info">Register</a>
                        <a href="{{ route('app.reports.antenatal', ['tab' => 'visits']) }}" class="btn btn-label-info">Visits</a>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Dental Report -->
        @can('read-dental')
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-primary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti tabler-smile icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Dental Report</h5>
                            <small class="text-muted">Visits &amp; procedures</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Dental visits, diagnoses and performed procedures with branch and clinician filters.
                    </p>
                    <a href="{{ route('app.reports.dental') }}" class="btn btn-primary w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>
        @endcan

        <!-- Ophthalmology Report -->
        @can('read-ophthalmology')
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-primary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti tabler-eye icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Ophthalmology Report</h5>
                            <small class="text-muted">Eye clinic &amp; procedures</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Eye clinic visits, diagnoses and performed procedures with Excel export.
                    </p>
                    <a href="{{ route('app.reports.ophthalmology') }}" class="btn btn-primary w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>
        @endcan

        <!-- Dialysis Report -->
        @can('read-dialysis')
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti tabler-activity icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Dialysis Report</h5>
                            <small class="text-muted">Sessions &amp; utilisation</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Session register, treatment hours and station/machine utilisation with export.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="{{ route('app.reports.dialysis') }}" class="btn btn-warning">Register</a>
                        <a href="{{ route('app.reports.dialysis', ['tab' => 'utilisation']) }}" class="btn btn-label-warning">Utilisation</a>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Quick Stats (computed by the dashboard registry query, never in Blade) -->
        <x-reports.summary-card
            label="Today's Check-ins"
            :value="number_format($quickStats['check_ins_today'])"
            icon="tabler-calendar-check"
            color="success"
            col="col-md-6 col-lg-4"
        />
        <x-reports.summary-card
            label="Today's Revenue"
            :value="number_format($quickStats['revenue_today'], 2)"
            prefix="₦"
            icon="tabler-currency-naira"
            color="info"
            col="col-md-6 col-lg-4"
        />
        <x-reports.summary-card
            label="Total Patients"
            :value="number_format($quickStats['total_patients'])"
            icon="tabler-users"
            color="primary"
            col="col-md-6 col-lg-4"
        />
    </div>
</div>
@endsection
