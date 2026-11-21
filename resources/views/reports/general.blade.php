@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">General Report</h4>
            <p class="text-muted mb-0">Overall hospital statistics and performance</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Reports
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.general')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :tab="$tab"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'general.'.$tab], request()->query()))"
    />

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <x-reports.summary-card
            label="Total Patients"
            :value="number_format($total_patients)"
            icon="tabler-users"
            color="primary"
        />
        <x-reports.summary-card
            label="Total Check-ins"
            :value="number_format($total_check_ins)"
            icon="tabler-clipboard-check"
            color="success"
        />
        <x-reports.summary-card
            label="Total Revenue"
            :value="number_format($total_revenue, 2)"
            prefix="₦"
            icon="tabler-currency-naira"
            color="info"
        />
        <x-reports.summary-card
            label="Outstanding"
            :value="number_format($outstanding_balance, 2)"
            prefix="₦"
            icon="tabler-alert-circle"
            color="warning"
        />
    </div>

    <!-- Charts (Larapex/ApexCharts; ApexCharts is already loaded by the layout) -->
    <div class="row g-4 mb-4">
        <x-reports.chart-card :chart="$genderChart" title="Patients by Gender" />
        <x-reports.chart-card :chart="$checkInsChart" title="Daily Check-ins" />
    </div>

    <!-- Detail tabs -->
    <x-reports.tab-nav :tabs="$tabs" :active="$tab" />

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ $tabs[$tab] }}</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
