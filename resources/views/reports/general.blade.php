@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">General Report</h4>
            <p class="text-muted mb-0">Overall hospital statistics and performance</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Reports
        </a>
    </div>

    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.reports.general') }}" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ request('start_date', $start_date->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ request('end_date', $end_date->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                    <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                        <i class="ti tabler-printer me-1"></i> Print
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-primary">
                            <i class="ti tabler-users icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Patients</small>
                            <h4 class="mb-0">{{ number_format($total_patients) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-success">
                            <i class="ti tabler-clipboard-check icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Check-ins</small>
                            <h4 class="mb-0">{{ number_format($total_check_ins) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-info">
                            <i class="ti tabler-currency-naira icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Revenue</small>
                            <h4 class="mb-0">₦{{ number_format($total_revenue, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-warning">
                            <i class="ti tabler-alert-circle icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Outstanding</small>
                            <h4 class="mb-0">₦{{ number_format($outstanding_balance, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Patients by Gender</h5>
                </div>
                <div class="card-body">
                    <canvas id="genderChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daily Check-ins</h5>
                </div>
                <div class="card-body">
                    <canvas id="checkInsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Gender Chart
const genderCtx = document.getElementById('genderChart').getContext('2d');
new Chart(genderCtx, {
    type: 'pie',
    data: {
        labels: {!! json_encode($patients_by_gender->pluck('gender')) !!},
        datasets: [{
            data: {!! json_encode($patients_by_gender->pluck('count')) !!},
            backgroundColor: ['#696cff', '#ff3e1d', '#ffab00']
        }]
    }
});

// Check-ins Chart
const checkInsCtx = document.getElementById('checkInsChart').getContext('2d');
new Chart(checkInsCtx, {
    type: 'line',
    data: {
        labels: {!! json_encode($daily_check_ins->pluck('date')) !!},
        datasets: [{
            label: 'Check-ins',
            data: {!! json_encode($daily_check_ins->pluck('count')) !!},
            borderColor: '#696cff',
            tension: 0.4
        }]
    }
});
</script>
@endpush
@endsection
