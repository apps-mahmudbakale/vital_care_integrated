@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Pharmacy Report</h4>
            <p class="text-muted mb-0">Pharmacy department analytics</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.pharmacy')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :tab="$tab"
        :show-dates="!$isInventoryTab"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => $reportKey], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Requests" :value="number_format($total_requests)" icon="tabler-pill" color="warning" />
        <x-reports.summary-card label="Packaged" :value="number_format($packaged_requests)" icon="tabler-package" color="info" />
        <x-reports.summary-card label="Done" :value="number_format($done_requests)" icon="tabler-circle-check" color="secondary" />
        <x-reports.summary-card label="Pending" :value="number_format($pending_requests)" icon="tabler-clock" color="warning" />
        <x-reports.summary-card label="Total Quantity" :value="number_format($total_quantity)" icon="tabler-box" color="primary" />
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Top Drugs</h5></div>
                <x-reports.report-table
                    :columns="[['label' => 'Drug Name', 'key' => 'drug_name'], ['label' => 'Requests', 'key' => 'count', 'format' => 'number', 'align' => 'right'], ['label' => 'Total Qty', 'key' => 'total_quantity', 'format' => 'number', 'align' => 'right']]"
                    :rows="$requests_by_drug->take(15)"
                    empty="No pharmacy requests in this period."
                />
            </div>
        </div>
        <x-reports.chart-card :chart="$statusChart" title="Status Distribution" />
    </div>

    <x-reports.tab-nav :tabs="$tabs" :active="$tab" />

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                {{ $tabs[$tab] }}
                @if($isInventoryTab)<small class="text-muted fw-normal">— current stock snapshot, not date-bound</small>@endif
            </h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
