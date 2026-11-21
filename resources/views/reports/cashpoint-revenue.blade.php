@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Cash Point Revenue</h4>
            <p class="text-muted mb-0">Collections grouped by cash point and payment method</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.financial-tabs active="cashpoint-revenue" />

    <x-reports.filter-bar
        :action="route('app.reports.cashpoint-revenue')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'cashpoint-revenue'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Revenue" :value="number_format($total_revenue, 2)" prefix="₦" icon="tabler-currency-naira" color="success" col="col-md-4" />
        <x-reports.summary-card label="Active Cash Points" :value="$revenue_by_cashpoint->count()" icon="tabler-building-bank" color="primary" col="col-md-4" />
        <x-reports.summary-card label="Total Transactions" :value="number_format($revenue_by_cashpoint->sum('count'))" icon="tabler-receipt" color="info" col="col-md-4" />
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-7">
            <x-reports.chart-card :chart="$cashpointChart" title="Revenue by Cash Point" col="col-12" />
        </div>
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Revenue by Cash Point</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Cash Point</th><th class="text-end">Transactions</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @forelse($revenue_by_cashpoint as $row)
                                <tr>
                                    <td>{{ $row->cashpoint_name ?: 'Unknown' }}</td>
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
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-5">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Payment Methods by Cash Point</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Cash Point</th><th>Method</th><th class="text-end">Total</th></tr></thead>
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

        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Daily Revenue by Cash Point</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead><tr><th>Date</th><th>Cash Point</th><th class="text-end">Transactions</th><th class="text-end">Total</th></tr></thead>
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
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Transactions</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
