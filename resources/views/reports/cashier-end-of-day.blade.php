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
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'cashier-end-of-day'], request()->query()))"
        date-picker
        :inline="true"
    />

    <div class="row g-4">
        <div class="col-12">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Cashier Summary — {{ $start_date->format('d M Y') }}@if($end_date->toDateString() !== $start_date->toDateString()) &ndash; {{ $end_date->format('d M Y') }}@endif</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Cashier</th><th>Payment Method</th><th class="text-end">Transactions</th><th class="text-end">Total Collected</th></tr></thead>
                            <tbody>
                                @forelse($cashier_summary as $row)
                                <tr>
                                    <td>{{ $row->firstname }} {{ $row->lastname }}</td>
                                    <td>{{ $row->method_name }}</td>
                                    <td class="text-end">{{ $row->count }}</td>
                                    <td class="text-end">₦{{ number_format($row->total, 2) }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No transactions for this period.</td></tr>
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

    </div>

</div>
@endsection
