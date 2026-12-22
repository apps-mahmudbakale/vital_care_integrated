@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Procedure Report</h4>
            <p class="text-muted mb-0">Performed procedures across all departments</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Procedure Orders</h5>
                <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
            </div>
            <x-reports.filter-bar
                bare
                :action="route('app.reports.procedures')"
                :filter="$filter"
                :branches="$branches"
                :show-branch="$is_super_admin"
                :fields="$filterFields"
                date-picker
                date-picker-label="Procedure Date"
                :print="true"
                :export="route('app.reports.export', array_merge(['report' => 'procedures'], request()->query()))"
            />
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
