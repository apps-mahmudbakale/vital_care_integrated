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
            <a class="nav-link active" href="{{ route('app.reports.revenue') }}">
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

    @if ($errors->has('date_range'))
        <div class="alert alert-danger mb-4">
            <i class="ti tabler-alert-circle me-1"></i> {{ $errors->first('date_range') }}
        </div>
    @endif

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.reports.revenue') }}" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" value="{{ $start_date }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" value="{{ $end_date }}">
                </div>
                <div class="col-md-2">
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
                <div class="col-md-2">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method_id" class="form-select">
                        <option value="">All Methods</option>
                        @foreach($payment_methods as $pm)
                            <option value="{{ $pm->id }}" {{ $payment_method_id == $pm->id ? 'selected' : '' }}>
                                {{ $pm->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Service Category</label>
                    <select name="service" class="form-select">
                        <option value="">All Categories</option>
                        @foreach($services as $key => $label)
                            <option value="{{ $key }}" {{ $service == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if($is_super_admin)
                <div class="col-md-2">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="form-select">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ $branch_id == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="ti tabler-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('app.reports.revenue.export', request()->query()) }}" class="btn btn-success">
                        <i class="ti tabler-file-spreadsheet me-1"></i> Export
                    </a>
                </div>
            </form>
        </div>
    </div>

    @if($total_revenue == 0 && $daily_revenue->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="ti tabler-chart-bar-off" style="font-size: 3rem; color: #8592a3;"></i>
                <h5 class="mt-3 text-muted">No revenue data available</h5>
                <p class="text-muted mb-0">No payments found for the selected filters and date range.</p>
            </div>
        </div>
    @else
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
        </div>

        <!-- Daily Revenue Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">Daily Revenue</h5>
            </div>
            <div class="card-body">
                <canvas id="dailyRevenueChart" style="max-height: 300px;"></canvas>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Revenue by Payment Method -->
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">By Payment Method</h5>
                    </div>
                    <div class="card-body">
                        @if($revenue_by_method->isNotEmpty())
                            <canvas id="methodChart" style="max-height: 200px;" class="mb-3"></canvas>
                        @endif
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th class="text-end">Count</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($revenue_by_method as $row)
                                    <tr>
                                        <td>{{ $row->method_name ?? 'Unknown' }}</td>
                                        <td class="text-end">{{ $row->count }}</td>
                                        <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="text-center text-muted">No data</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Revenue by Cash Point -->
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">By Cash Point</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Cash Point</th>
                                        <th class="text-end">Count</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($revenue_by_cashpoint as $row)
                                    <tr>
                                        <td>{{ optional($cash_points->firstWhere('id', $row->cashpoint_id))->name ?? 'Unknown' }}</td>
                                        <td class="text-end">{{ $row->count }}</td>
                                        <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="text-center text-muted">No data</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue by Service -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">By Service</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th class="text-end">Count</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($revenue_by_service as $row)
                            <tr>
                                <td>{{ $row->service ?? 'Unspecified' }}</td>
                                <td class="text-end">{{ $row->count }}</td>
                                <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted">No data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
@if($daily_revenue->isNotEmpty())
// Daily Revenue Bar Chart
new Chart(document.getElementById('dailyRevenueChart').getContext('2d'), {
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
        responsive: true,
        scales: { y: { beginAtZero: true } },
        plugins: {
            tooltip: {
                callbacks: {
                    label: ctx => '₦' + Number(ctx.raw).toLocaleString()
                }
            }
        }
    }
});
@endif

@if($revenue_by_method->isNotEmpty())
// Payment Method Doughnut Chart
const methodColors = ['#696cff','#71dd37','#ffab00','#ff3e1d','#03c3ec','#8592a3'];
const methodLabels = {!! json_encode($revenue_by_method->pluck('method_name')->values()) !!};
const methodTotals = {!! json_encode($revenue_by_method->pluck('total')->values()) !!};
new Chart(document.getElementById('methodChart').getContext('2d'), {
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
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.label + ': ₦' + Number(ctx.raw).toLocaleString()
                }
            }
        }
    }
});
@endif
</script>
@endpush
@endsection
