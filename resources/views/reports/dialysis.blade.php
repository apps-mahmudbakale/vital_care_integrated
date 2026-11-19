@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Dialysis Report</h4>
            <p class="text-muted mb-0">Dialysis sessions, station and machine utilisation</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.filter-bar
        :action="route('app.reports.dialysis')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :tab="$tab"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => $reportKey], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Sessions" :value="number_format($sessions)" icon="tabler-activity" color="info" />
        <x-reports.summary-card label="Completed" :value="number_format($completed)" icon="tabler-check" color="success" />
        <x-reports.summary-card label="Cancelled" :value="number_format($cancelled)" icon="tabler-x" color="danger" />
        <x-reports.summary-card label="Treatment Hours" :value="number_format($hours, 1)" icon="tabler-clock" color="warning" />
    </div>

    @if($tab === 'utilisation')
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">By Station</h5></div>
                    <x-reports.report-table
                        :columns="[['label' => 'Station', 'key' => 'label'], ['label' => 'Sessions', 'key' => 'sessions', 'format' => 'number', 'align' => 'right'], ['label' => 'Hours', 'key' => 'hours', 'format' => 'number', 'align' => 'right']]"
                        :rows="$utilisation['by_station']"
                        empty="No station activity in this period."
                    />
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">By Machine</h5></div>
                    <x-reports.report-table
                        :columns="[['label' => 'Machine', 'key' => 'label'], ['label' => 'Sessions', 'key' => 'sessions', 'format' => 'number', 'align' => 'right'], ['label' => 'Hours', 'key' => 'hours', 'format' => 'number', 'align' => 'right']]"
                        :rows="$utilisation['by_machine']"
                        empty="No machine activity in this period."
                    />
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header"><h5 class="card-title mb-0">Outcomes</h5></div>
                    <x-reports.report-table
                        :columns="[['label' => 'Outcome', 'key' => 'label'], ['label' => 'Count', 'key' => 'count', 'format' => 'number', 'align' => 'right']]"
                        :rows="$utilisation['outcomes']"
                        empty="No outcomes recorded in this period."
                    />
                </div>
            </div>
        </div>
    @endif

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
