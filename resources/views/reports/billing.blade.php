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

    <x-reports.financial-tabs active="billing" />

    <x-reports.filter-bar
        :action="route('app.reports.billing')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'billing'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Billings" :value="number_format($total_billings, 2)" prefix="₦" icon="tabler-receipt" color="primary" />
        <x-reports.summary-card label="Total Payments" :value="number_format($total_payments, 2)" prefix="₦" icon="tabler-currency-naira" color="success" />
        <x-reports.summary-card label="Paid" :value="number_format($paid_billings, 2)" prefix="₦" icon="tabler-check" color="info" />
        <x-reports.summary-card label="Outstanding" :value="number_format($outstanding_balance, 2)" prefix="₦" icon="tabler-alert-circle" color="danger" />
    </div>

    <div class="row g-4 mb-4">
        <x-reports.chart-card :chart="$dailyChart" title="Daily Revenue" col="col-md-8" />
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Payment Methods</h5></div>
                <div class="card-body">
                    {!! $methodChart->container() !!}
                    <div class="table-responsive mt-3">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Method</th><th class="text-end">Count</th><th class="text-end">Amount</th></tr>
                            </thead>
                            <tbody>
                                @forelse($payments_by_method as $payment)
                                <tr>
                                    <td>{{ $payment->method_name }}</td>
                                    <td class="text-end">{{ $payment->count }}</td>
                                    <td class="text-end">₦{{ number_format($payment->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No payments for this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Billings by Service</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Service</th><th class="text-end">Count</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @forelse($billings_by_service as $billing)
                                <tr>
                                    <td>{{ $billing->service ?: 'Unspecified' }}</td>
                                    <td class="text-end">{{ $billing->count }}</td>
                                    <td class="text-end">₦{{ number_format($billing->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No billings for this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Unpaid Bills</h5>
                    <span class="badge bg-label-warning">₦{{ number_format($unpaid_billings, 2) }}</span>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-0">Outstanding balances exclude paid and void bills. Open the revenue report for the payment ledger.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Bills</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>

@push('scripts')
{!! $methodChart->script() !!}
@endpush
@endsection
