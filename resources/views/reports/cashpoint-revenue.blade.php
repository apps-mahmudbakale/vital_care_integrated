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
            <a class="nav-link" href="{{ route('app.reports.billing') }}">
                <i class="ti tabler-receipt me-1"></i> Billing Overview
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('app.reports.revenue') }}">
                <i class="ti tabler-chart-bar me-1"></i> Revenue Report
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('app.reports.cashpoint-revenue') }}">
                <i class="ti tabler-building-bank me-1"></i> Cash Point Revenue
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('app.reports.cashier-end-of-day') }}">
                <i class="ti tabler-clock-check me-1"></i> Cashier End of Day
            </a>
        </li>
    </ul>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.reports.cashpoint-revenue') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $start_date }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $end_date }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Cash Point</label>
                    <select name="cashpoint_id" class="form-select">
                        <option value="">All Cash Points</option>
                        @foreach($cash_points as $cp)
                            <option value="{{ $cp->id }}" {{ $cashpoint_id == $cp->id ? 'selected' : '' }}>
                                {{ $cp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                    <button type="button" class="btn btn-label-secondary" onclick="window.print()">
                        <i class="ti tabler-printer me-1"></i> Print
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Total Revenue Card -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-success">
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
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-primary">
                            <i class="ti tabler-building-bank icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Active Cash Points</small>
                            <h4 class="mb-0">{{ $revenue_by_cashpoint->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-info">
                            <i class="ti tabler-receipt icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Transactions</small>
                            <h4 class="mb-0">{{ $revenue_by_cashpoint->sum('count') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Revenue by Cash Point Chart + Table -->
        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Revenue by Cash Point</h5>
                </div>
                <div class="card-body">
                    @if($revenue_by_cashpoint->isNotEmpty())
                        <canvas id="cashpointChart" style="max-height: 220px;" class="mb-3"></canvas>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Cash Point</th>
                                    <th class="text-end">Transactions</th>
                                    <th class="text-end">Total Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($revenue_by_cashpoint as $row)
                                <tr>
                                    <td>{{ $row->cashpoint_name }}</td>
                                    <td class="text-end">{{ $row->count }}</td>
                                    <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No data for selected period.</td></tr>
                                @endforelse
                            </tbody>
                            @if($revenue_by_cashpoint->isNotEmpty())
                            <tfoot class="table-light">
                                <tr>
                                    <td class="fw-bold">Total</td>
                                    <td class="text-end fw-bold">{{ $revenue_by_cashpoint->sum('count') }}</td>
                                    <td class="text-end fw-bold">₦{{ number_format($revenue_by_cashpoint->sum('total'), 2) }}</td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Method Breakdown per Cash Point -->
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Methods by Cash Point</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Cash Point</th>
                                    <th>Method</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($method_by_cashpoint as $row)
                                <tr>
                                    <td>{{ $row->cashpoint_name }}</td>
                                    <td>{{ $row->method_name }}</td>
                                    <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Breakdown -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Daily Revenue by Cash Point</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Cash Point</th>
                            <th class="text-end">Transactions</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daily_by_cashpoint as $row)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($row->date)->format('d M Y') }}</td>
                            <td>{{ $row->cashpoint_name }}</td>
                            <td class="text-end">{{ $row->count }}</td>
                            <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No data for selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
@if($revenue_by_cashpoint->isNotEmpty())
const cpColors = ['#696cff','#71dd37','#ffab00','#ff3e1d','#03c3ec','#8592a3','#a8b1bb'];
const cpLabels = {!! json_encode($revenue_by_cashpoint->pluck('cashpoint_name')->values()) !!};
const cpTotals = {!! json_encode($revenue_by_cashpoint->pluck('total')->values()) !!};
new Chart(document.getElementById('cashpointChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: cpLabels,
        datasets: [{
            label: 'Revenue (₦)',
            data: cpTotals,
            backgroundColor: cpColors.slice(0, cpLabels.length),
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        scales: { y: { beginAtZero: true } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: { label: ctx => '₦' + Number(ctx.raw).toLocaleString() }
            }
        }
    }
});
@endif
</script>
@endpush
@endsection
