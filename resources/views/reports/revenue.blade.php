@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Revenue Report</h4>
            <p class="text-muted mb-0">Service charges generated — paid and unpaid, self-pay and insurance</p>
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
        :date-picker="true"
        :inline="true"
    />

    @if($rows->total() === 0)
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="ti tabler-chart-bar-off" style="font-size: 3rem; color: #8592a3;"></i>
                <h5 class="mt-3 text-muted">No revenue data available</h5>
                <p class="text-muted mb-0">No service charges found for the selected filters and date range.</p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Service Charges</h5>
                <span class="badge bg-label-primary">₦{{ number_format($total_revenue ?? 0, 2) }} · {{ $rows->total() }} records</span>
            </div>
            <div class="revenue-table">
                <x-reports.report-table :columns="$columns" :rows="$rows" />
            </div>
        </div>
    @endif
</div>

<style>
    .revenue-table table th,
    .revenue-table table td {
        white-space: normal;
        font-size: 0.8rem;
    }
</style>
@endsection
