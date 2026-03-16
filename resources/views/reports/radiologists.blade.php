@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Radiologists Report</h1>
            <p class="text-muted mb-0">Performance and earnings overview</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-secondary">
            <i class="ti tabler-arrow-left"></i> Back to Reports
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.reports.radiologists') }}" class="row g-3">
                <div class="col-md-5">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" 
                           value="{{ request('start_date', $start_date instanceof \Carbon\Carbon ? $start_date->format('Y-m-d') : $start_date) }}">
                </div>
                <div class="col-md-5">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" 
                           value="{{ request('end_date', $end_date instanceof \Carbon\Carbon ? $end_date->format('Y-m-d') : $end_date) }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ti tabler-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-primary">
                                <i class="ti tabler-users fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <small class="text-muted d-block">Active Radiologists</small>
                            <h4 class="mb-0">{{ $total_radiologists }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-success">
                                <i class="ti tabler-file-text fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Reports</small>
                            <h4 class="mb-0">{{ $total_reports }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-wallet fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Earnings</small>
                            <h4 class="mb-0">₦{{ number_format($total_earnings, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar flex-shrink-0 me-3">
                            <span class="avatar-initial rounded bg-label-warning">
                                <i class="ti tabler-clock fs-4"></i>
                            </span>
                        </div>
                        <div>
                            <small class="text-muted d-block">Pending Earnings</small>
                            <h4 class="mb-0">₦{{ number_format($pending_earnings, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Reports Over Time</h5>
                </div>
                <div class="card-body">
                    <canvas id="dailyReportsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Earnings by Status</h5>
                </div>
                <div class="card-body">
                    <canvas id="earningsStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Radiologist Performance</h5>
            <button onclick="window.print()" class="btn btn-sm btn-primary">
                <i class="ti tabler-printer"></i> Print
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Radiologist</th>
                            <th>Reports Completed</th>
                            <th>Total Earnings</th>
                            <th>Paid</th>
                            <th>Pending</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($radiologists_performance as $performance)
                            <tr>
                                <td>{{ $performance['name'] }}</td>
                                <td>{{ $performance['reports_count'] }}</td>
                                <td>₦{{ number_format($performance['total_earnings'], 2) }}</td>
                                <td>
                                    <span class="badge bg-success">
                                        ₦{{ number_format($performance['paid_earnings'], 2) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-warning">
                                        ₦{{ number_format($performance['pending_earnings'], 2) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <p class="text-muted mb-0">No data available for the selected period.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td>Total</td>
                            <td>{{ $total_reports }}</td>
                            <td>₦{{ number_format($total_earnings, 2) }}</td>
                            <td>₦{{ number_format($paid_earnings, 2) }}</td>
                            <td>₦{{ number_format($pending_earnings, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Daily Reports Chart
    const dailyReportsCtx = document.getElementById('dailyReportsChart').getContext('2d');
    new Chart(dailyReportsCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode($daily_reports->pluck('date')) !!},
            datasets: [{
                label: 'Reports Completed',
                data: {!! json_encode($daily_reports->pluck('count')) !!},
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Earnings Status Chart
    const earningsStatusCtx = document.getElementById('earningsStatusChart').getContext('2d');
    new Chart(earningsStatusCtx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($earnings_by_status->pluck('status')) !!},
            datasets: [{
                data: {!! json_encode($earnings_by_status->pluck('total')) !!},
                backgroundColor: [
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(255, 206, 86, 0.8)',
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                }
            }
        }
    });
</script>
@endpush
@endsection
