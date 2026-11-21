@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Revenue Report</h4>
            <p class="text-muted mb-0">Payments collected across cash points and services</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.financial-tabs active="revenue" />

    <x-reports.filter-bar
        :action="route('app.reports.revenue')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'revenue'], request()->query()))"
        :export-csv="route('app.reports.revenue.export', request()->query())"
    />

    @if($total_revenue == 0 && $rows->total() === 0)
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="ti tabler-chart-bar-off" style="font-size: 3rem; color: #8592a3;"></i>
                <h5 class="mt-3 text-muted">No revenue data available</h5>
                <p class="text-muted mb-0">No payments found for the selected filters and date range.</p>
            </div>
        </div>
    @else
        <div class="row g-4 mb-4">
            <x-reports.summary-card label="Total Revenue" :value="number_format($total_revenue, 2)" prefix="₦" icon="tabler-currency-naira" color="success" col="col-md-4" />
            <x-reports.summary-card label="Transactions" :value="number_format($rows->total())" icon="tabler-receipt" color="primary" col="col-md-4" />
            <x-reports.summary-card label="Payment Methods" :value="$revenue_by_method->count()" icon="tabler-credit-card" color="info" col="col-md-4" />
        </div>

        <x-reports.chart-card :chart="$dailyChart" title="Daily Revenue" col="col-md-12" />

        <div class="row g-4 my-1">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">By Payment Method</h5></div>
                    <div class="card-body">
                        @if($revenue_by_method->isNotEmpty())
                        {!! $methodChart->container() !!}
                        @endif
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Method</th><th class="text-end">Count</th><th class="text-end">Total</th></tr></thead>
                                <tbody>
                                    @forelse($revenue_by_method as $row)
                                    <tr>
                                        <td>{{ $row->method_name }}</td>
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

            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">By Cash Point</h5></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead><tr><th>Cash Point</th><th class="text-end">Count</th><th class="text-end">Total</th></tr></thead>
                                <tbody>
                                    @forelse($revenue_by_cashpoint as $row)
                                    <tr>
                                        <td>{{ $row->cashpoint_name ?: 'Unknown' }}</td>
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

        <div class="card mb-4">
            <div class="card-header"><h5 class="card-title mb-0">By Service</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Service</th><th class="text-end">Count</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            @forelse($revenue_by_service as $row)
                            <tr>
                                <td>{{ $row->service ?: 'Unspecified' }}</td>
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

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Transactions</h5>
                <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
            </div>
            <x-reports.report-table :columns="$columns" :rows="$rows" />
        </div>
    @endif
</div>

@push('scripts')
{!! $methodChart->script() !!}
@endpush
@endsection
