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
        <!-- Radiologist Report -->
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
                            <h5 class="mb-0">Radiologist Report</h5>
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

        <!-- Orders Report -->
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar avatar-lg me-3">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-clipboard-list icon-lg"></i>
                            </span>
                        </div>
                        <div>
                            <h5 class="mb-0">Orders Report</h5>
                            <small class="text-muted">Orders tracking & reporting</small>
                        </div>
                    </div>
                    <p class="text-muted small mb-3">
                        Review radiology orders and generate reports for assigned orders.
                    </p>
                    <a href="{{ route('app.ris.orders.index') }}" class="btn btn-info w-100">
                        <i class="ti tabler-eye me-1"></i> View Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
