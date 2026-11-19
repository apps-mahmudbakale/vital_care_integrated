@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Ophthalmology Report</h4>
            <p class="text-muted mb-0">Eye clinic visits and procedures across branches</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.ophthalmology')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :tab="$tab"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => $reportKey], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Eye Visits" :value="number_format($total_records)" icon="tabler-eye" color="primary" />
        <x-reports.summary-card label="Unique Patients" :value="number_format($unique_patients)" icon="tabler-users" color="info" />
        <x-reports.summary-card label="Procedures" :value="number_format($total_procedures)" icon="tabler-activity" color="success" />
    </div>

    <div class="row g-4 mb-4">
        <x-reports.chart-card :chart="$dailyChart" title="Daily Visits" />
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Visits by Diagnosis</h5></div>
                <x-reports.report-table
                    :columns="[['label' => 'Diagnosis', 'key' => 'label'], ['label' => 'Visits', 'key' => 'count', 'format' => 'number', 'align' => 'right']]"
                    :rows="$records_by_diagnosis"
                    empty="No diagnoses recorded in this period."
                />
            </div>
        </div>
    </div>

    <x-reports.tab-nav :tabs="$tabs" :active="$tab" />

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">{{ $tabs[$tab] }}</h5>
            <span class="badge bg-label-primary">{{ $rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $rows->total() : $rows->count() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
