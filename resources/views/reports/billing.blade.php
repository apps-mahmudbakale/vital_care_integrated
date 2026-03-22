@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Billing Report</h4>
            <p class="text-muted mb-0">Financial analytics and revenue tracking</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <!-- Tab Navigation -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('app.reports.billing') }}">
                <i class="ti tabler-receipt me-1"></i> Billing Overview
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('app.reports.revenue') }}">
                <i class="ti tabler-chart-bar me-1"></i> Revenue Report
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('app.reports.cashpoint-revenue') }}">
                <i class="ti tabler-building-bank me-1"></i> Cash Point Revenue
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('app.reports.cashier-end-of-day') }}">
                <i class="ti tabler-clock-check me-1"></i> Cashier End of Day
            </a>
        </li>
    </ul>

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
                        <div class="avatar avatar-md me-3 bg-label-primary">
                            <i class="ti tabler-receipt icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Billings</small>
                            <h4 class="mb-0">₦{{ number_format($total_billings, 2) }}</h4>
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
                            <i class="ti tabler-currency-naira icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Payments</small>
                            <h4 class="mb-0">₦{{ number_format($total_payments, 2) }}</h4>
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
                            <i class="ti tabler-check icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Paid</small>
                            <h4 class="mb-0">₦{{ number_format($paid_billings, 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-danger">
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

    <!-- Charts and Tables -->
    <div class="row g-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daily Revenue</h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Methods</h5>
                </div>
                <div class="card-body">
                    <canvas id="paymentMethodChart" style="max-height: 220px;"></canvas>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments_by_method as $payment)
                                <tr>
                                    <td>{{ $payment['method'] }}</td>
                                    <td class="text-end">{{ $payment['count'] }}</td>
                                    <td class="text-end">₦{{ number_format($payment['total'], 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Revenue by Service</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th class="text-end">Count</th>
                                    <th class="text-end">Total Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($billings_by_service as $billing)
                                <tr>
                                    <td>{{ $billing->service }}</td>
                                    <td class="text-end">{{ $billing->count }}</td>
                                    <td class="text-end">₦{{ number_format($billing->total, 2) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Daily Revenue Bar Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($daily_revenue->pluck('date')) !!},
        datasets: [{
            label: 'Revenue (₦)',
            data: {!! json_encode($daily_revenue->pluck('total')) !!},
            backgroundColor: '#696cff'
        }]
    },
    options: {
        scales: {
            y: { beginAtZero: true }
        }
    }
});

// Payment Methods Doughnut Chart
const methodLabels = {!! json_encode(collect($payments_by_method)->pluck('method')->values()) !!};
const methodTotals = {!! json_encode(collect($payments_by_method)->pluck('total')->values()) !!};
const methodColors = ['#696cff','#71dd37','#ffab00','#ff3e1d','#03c3ec','#8592a3','#a8b1bb'];

if (methodLabels.length > 0) {
    const pmCtx = document.getElementById('paymentMethodChart').getContext('2d');
    new Chart(pmCtx, {
        type: 'doughnut',
        data: {
            labels: methodLabels,
            datasets: [{
                data: methodTotals,
                backgroundColor: methodColors.slice(0, methodLabels.length),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 10 }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.label + ': ₦' + Number(ctx.raw).toLocaleString();
                        }
                    }
                }
            }
        }
    });
} else {
    document.getElementById('paymentMethodChart').insertAdjacentHTML(
        'beforebegin', '<p class="text-muted text-center py-3 mb-0">No payment data for this period.</p>'
    );
    document.getElementById('paymentMethodChart').style.display = 'none';
}
</script>
@endpush
@endsection
