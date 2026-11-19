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
                        Antenatal register with payment state, visit summary export, printable visits and bill/order reconciliation.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="{{ route('app.antenatal.reports.register') }}" class="btn btn-info">Register</a>
                        <a href="{{ route('app.antenatal.reports.visits') }}" class="btn btn-label-info">Visits</a>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        <!-- Quick Stats Card -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 bg-label-secondary">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-dark">
                                <i class="ti tabler-calendar-stats icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Quick Stats</h5>
                            <small class="text-muted">Today's overview</small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Today's Check-ins:</span>
                            <span class="fw-bold">{{ \App\Models\CheckIn::whereDate('check_in_date', today())->count() }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Today's Revenue:</span>
                            <span class="fw-bold">₦{{ number_format(\App\Models\Payment::whereDate('created_at', today())->sum('paying_amount'), 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Patients:</span>
                            <span class="fw-bold">{{ \App\Models\Patient::count() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
