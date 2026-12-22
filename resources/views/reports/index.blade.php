@extends('layouts.app')

@push('css')
<style>
    .stat-card {
        border-radius: 12px;
        border: none;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
    }
    .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }
    a.stat-card {
        color: inherit;
    }
    a.stat-card:hover {
        color: inherit;
    }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Reports & Analytics</h4>
            <p class="text-muted mb-0">View comprehensive reports across all departments</p>
        </div>
    </div>
    <div class="row">
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-info">
                        <i class="ti tabler-calendar-check text-info"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ $patientTodayCount }}</div>
                        <div class="text-muted small">Patients Today</div>
                        <a href="#" class="text-info small">Details..</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-primary">
                        <i class="ti tabler-users text-primary"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ $patientsCount }}</div>
                        <div class="text-muted small">Total Patients</div>
                        <a href="#" class="text-primary small">Details..</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-danger">
                        <i class="ti tabler-pill-off text-danger"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ $expiredDrugsCount }}</div>
                        <div class="text-muted small">Expired Drugs</div>
                        <a href="#" class="text-danger small">Details..</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-warning">
                        <i class="ti tabler-package-off text-warning"></i>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold">{{ $lowStockDrugsCount }}</div>
                        <div class="text-muted small">Low Stock Drugs</div>
                        <a href="#" class="text-warning small">Details..</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <h6 class="text-muted mb-3 mt-4">Report Categories</h6>
    <div class="row gy-4">
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.general') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-primary">
                        <i class="ti tabler-file-analytics text-primary"></i>
                    </div>
                    <div>
                        <div class="fw-bold">General</div>
                        <div class="text-muted small">Visits, registrations &amp; more</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.pharmacy') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-success">
                        <i class="ti tabler-pill text-success"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Pharmacy</div>
                        <div class="text-muted small">Sales, stock &amp; expiry</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.laboratory') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-info">
                        <i class="ti tabler-flask text-info"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Laboratory</div>
                        <div class="text-muted small">Tests &amp; requests</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.radiology') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-secondary">
                        <i class="ti tabler-scan text-secondary"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Radiology</div>
                        <div class="text-muted small">Imaging requests &amp; reports</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.procedures') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-warning">
                        <i class="ti tabler-clipboard-list text-warning"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Procedure Reports</div>
                        <div class="text-muted small">Performed procedures</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-4">
            <a href="{{ route('app.reports.billing') }}" class="card stat-card shadow-sm h-100 text-decoration-none">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-label-danger">
                        <i class="ti tabler-receipt text-danger"></i>
                    </div>
                    <div>
                        <div class="fw-bold">Billing</div>
                        <div class="text-muted small">Invoices, payments &amp; revenue</div>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>
@endsection
