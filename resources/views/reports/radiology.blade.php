@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Radiology Report</h4>
            <p class="text-muted mb-0">Imaging department analytics</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.radiology')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'radiology'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Requests" :value="number_format($total_requests)" icon="tabler-scan" color="info" />
        <x-reports.summary-card label="Completed" :value="number_format($completed_requests)" icon="tabler-check" color="success" />
        <x-reports.summary-card label="Pending" :value="number_format($pending_requests)" icon="tabler-clock" color="warning" />
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Requests by Test</h5></div>
                <x-reports.report-table
                    :columns="[['label' => 'Test Name', 'key' => 'test_name'], ['label' => 'Count', 'key' => 'count', 'format' => 'number', 'align' => 'right']]"
                    :rows="$requests_by_test"
                    empty="No radiology requests in this period."
                />
            </div>
        </div>
        <x-reports.chart-card :chart="$statusChart" title="Requests by Status" />
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Radiology Requests</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
