@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Pharmacy Report</h4>
            <p class="text-muted mb-0">Pharmacy department analytics</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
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
                        <div class="avatar avatar-md me-3 bg-label-warning">
                            <i class="ti tabler-pill icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Requests</small>
                            <h4 class="mb-0">{{ number_format($total_requests) }}</h4>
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
                            <i class="ti tabler-check icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Packaged</small>
                            <h4 class="mb-0">{{ number_format($packaged_requests) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-secondary">
                            <i class="ti tabler-circle-check icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Done</small>
                            <h4 class="mb-0">{{ number_format($done_requests) }}</h4>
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
                            <i class="ti tabler-clock icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Pending</small>
                            <h4 class="mb-0">{{ number_format($pending_requests) }}</h4>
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
                            <i class="ti tabler-package icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Quantity</small>
                            <h4 class="mb-0">{{ number_format($total_quantity) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables -->
    <div class="row g-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Drugs</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Drug Name</th>
                                    <th class="text-end">Requests</th>
                                    <th class="text-end">Total Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($requests_by_drug->take(15) as $drug)
                                <tr>
                                    <td>{{ $drug['drug_name'] }}</td>
                                    <td class="text-end">{{ $drug['count'] }}</td>
                                    <td class="text-end">{{ $drug['total_quantity'] }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Status Distribution</h5>
                </div>
                <div class="card-body">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('statusChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: {!! json_encode($requests_by_status->pluck('status')) !!},
        datasets: [{
            data: {!! json_encode($requests_by_status->pluck('count')) !!},
            backgroundColor: ['#ffab00', '#71dd37', '#ff3e1d']
        }]
    }
});
</script>
@endpush
@endsection
