@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Radiologists Report</h4>
            <p class="text-muted mb-0">Radiologist performance and earnings</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.radiologists')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'radiologists'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Active Radiologists" :value="number_format($total_radiologists)" icon="tabler-users" color="primary" />
        <x-reports.summary-card label="Reports" :value="number_format($total_reports)" icon="tabler-file-text" color="info" />
        <x-reports.summary-card label="Total Earnings" :value="number_format($total_earnings, 2)" prefix="₦" icon="tabler-wallet" color="success" />
        <x-reports.summary-card label="Pending Earnings" :value="number_format($pending_earnings, 2)" prefix="₦" icon="tabler-clock" color="warning" />
    </div>

    <div class="row g-4 mb-4">
        <x-reports.chart-card :chart="$dailyChart" title="Reports Over Time" />
        <x-reports.chart-card :chart="$statusChart" title="Earnings by Status" />
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Radiologist Performance</h5></div>
        <x-reports.report-table
            :columns="[
                ['label' => 'Radiologist', 'key' => 'name'],
                ['label' => 'Reports Completed', 'key' => 'reports_count', 'format' => 'number', 'align' => 'right'],
                ['label' => 'Total Earnings', 'key' => 'total_earnings', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Paid', 'key' => 'paid_earnings', 'format' => 'currency', 'align' => 'right'],
                ['label' => 'Pending', 'key' => 'pending_earnings', 'format' => 'currency', 'align' => 'right'],
            ]"
            :rows="$radiologists_performance"
            empty="No radiologist earnings in this period."
        />
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Earnings Detail</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
