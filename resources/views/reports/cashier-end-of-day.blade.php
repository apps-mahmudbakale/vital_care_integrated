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
            <a class="nav-link" href="{{ route('app.reports.cashpoint-revenue') }}">
                <i class="ti tabler-building-bank me-1"></i> Cash Point Revenue
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('app.reports.cashier-end-of-day') }}">
                <i class="ti tabler-clock-check me-1"></i> Cashier End of Day
            </a>
        </li>
    </ul>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('app.reports.cashier-end-of-day') }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" value="{{ $date }}">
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
                <div class="col-md-3">
                    <label class="form-label">Cashier</label>
                    <select name="user_id" class="form-select select2-cashier" id="cashierSelect">
                        <option value="">All Cashiers</option>
                        @foreach($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" {{ $user_id == $cashier->id ? 'selected' : '' }}>
                                {{ $cashier->firstname }} {{ $cashier->lastname }}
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
                    <a href="{{ route('app.reports.cashier-end-of-day.export', request()->query()) }}" class="btn btn-success">
                        <i class="ti tabler-file-spreadsheet me-1"></i> Export
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-md me-3 bg-label-success">
                            <i class="ti tabler-currency-naira icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Total Collected</small>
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
                            <i class="ti tabler-users icon-md"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block">Cashiers Active</small>
                            <h4 class="mb-0">{{ $cashier_summary->groupBy('user_id')->count() }}</h4>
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
                            <h4 class="mb-0">{{ $transactions->count() }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Cashier Summary -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Cashier Summary — {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Cashier</th>
                                    <th>Cash Point</th>
                                    <th class="text-end">Txns</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cashier_summary as $row)
                                <tr>
                                    <td>{{ $row->firstname }} {{ $row->lastname }}</td>
                                    <td>{{ $row->cashpoint_name }}</td>
                                    <td class="text-end">{{ $row->count }}</td>
                                    <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No transactions for this date.</td></tr>
                                @endforelse
                            </tbody>
                            @if($cashier_summary->isNotEmpty())
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="2" class="fw-bold">Total</td>
                                    <td class="text-end fw-bold">{{ $cashier_summary->sum('count') }}</td>
                                    <td class="text-end fw-bold">₦{{ number_format($cashier_summary->sum('total'), 2) }}</td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Method Breakdown -->
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment Method Breakdown</h5>
                </div>
                <div class="card-body">
                    @if($method_breakdown->isNotEmpty())
                        <canvas id="methodChart" style="max-height: 180px;" class="mb-3"></canvas>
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
                                @forelse($method_breakdown as $row)
                                <tr>
                                    <td>{{ $row->method_name }}</td>
                                    <td class="text-end">{{ $row->count }}</td>
                                    <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No data.</td></tr>
                                @endforelse
                            </tbody>
                            @if($method_breakdown->isNotEmpty())
                            <tfoot class="table-light">
                                <tr>
                                    <td class="fw-bold">Total</td>
                                    <td class="text-end fw-bold">{{ $method_breakdown->sum('count') }}</td>
                                    <td class="text-end fw-bold">₦{{ number_format($method_breakdown->sum('total'), 2) }}</td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Transactions -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Transaction Detail</h5>
            <small class="text-muted">{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</small>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Bill Ref</th>
                            <th>Service</th>
                            <th>Cashier</th>
                            <th>Cash Point</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $txn)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($txn->created_at)->format('h:i A') }}</td>
                            <td><small class="text-muted">{{ $txn->bill_ref }}</small></td>
                            <td>{{ \Illuminate\Support\Str::limit($txn->service, 30) }}</td>
                            <td>{{ $txn->firstname }} {{ $txn->lastname }}</td>
                            <td>{{ $txn->cashpoint_name }}</td>
                            <td>{{ $txn->method_name }}</td>
                            <td class="text-end">₦{{ number_format($txn->paying_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No transactions found.</td></tr>
                        @endforelse
                    </tbody>
                    @if($transactions->isNotEmpty())
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="6" class="fw-bold text-end">Total</td>
                            <td class="text-end fw-bold">₦{{ number_format($transactions->sum('paying_amount'), 2) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
@if($method_breakdown->isNotEmpty())
const methodColors = ['#696cff','#71dd37','#ffab00','#ff3e1d','#03c3ec','#8592a3'];
const methodLabels = {!! json_encode($method_breakdown->pluck('method_name')->values()) !!};
const methodTotals = {!! json_encode($method_breakdown->pluck('total')->values()) !!};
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
                callbacks: { label: ctx => ctx.label + ': ₦' + Number(ctx.raw).toLocaleString() }
            }
        }
    }
});
@endif
</script>
<script>
$(document).ready(function () {
    if ($.fn.select2) {
        $('#cashierSelect').select2({
            placeholder: 'All Cashiers',
            allowClear: true,
            width: '100%'
        });
    }
});
</script>
@endpush
@endsection
