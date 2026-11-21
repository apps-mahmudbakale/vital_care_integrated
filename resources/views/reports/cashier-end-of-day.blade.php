@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Cashier End of Day</h4>
            <p class="text-muted mb-0">Daily collections by cashier, cash point and payment method</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.financial-tabs active="cashier-end-of-day" />

    <x-reports.filter-bar
        :action="route('app.reports.cashier-end-of-day')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        date-name="date"
        :show-end-date="false"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'cashier-end-of-day'], request()->query()))"
        :export-csv="route('app.reports.cashier-end-of-day.export', request()->query())"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Collected" :value="number_format($total_revenue, 2)" prefix="₦" icon="tabler-currency-naira" color="success" col="col-md-4" />
        <x-reports.summary-card label="Cashiers Active" :value="$cashier_summary->pluck('user_id')->unique()->count()" icon="tabler-users" color="primary" col="col-md-4" />
        <x-reports.summary-card label="Total Transactions" :value="number_format($rows->total())" icon="tabler-receipt" color="info" col="col-md-4" />
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Cashier Summary — {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Cashier</th><th>Cash Point</th><th class="text-end">Txns</th><th class="text-end">Total</th></tr></thead>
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

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Payment Method Breakdown</h5></div>
                <div class="card-body">
                    @if($method_breakdown->isNotEmpty())
                    {!! $methodChart->container() !!}
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Method</th><th class="text-end">Count</th><th class="text-end">Total</th></tr></thead>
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

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Transaction Detail</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>

@push('scripts')
{!! $methodChart->script() !!}
@endpush
@endsection
