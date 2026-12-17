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

    {{-- Tabs styled like the billing page --}}
    <div class="report-tabs-wrapper mb-4">
        <ul class="nav nav-tabs report-tabs" role="tablist">
            @foreach($tabs as $key => $label)
                <li class="nav-item" role="presentation">
                    <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
                       href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]) }}"
                       role="tab">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">
                    {{ $tabs[$tab] }}
                    @if($isInventoryTab)<small class="text-muted fw-normal">— current stock snapshot, not date-bound</small>@endif
                </h5>
                <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
            </div>
            <x-reports.filter-bar
                bare
                :action="route('app.reports.pharmacy')"
                :filter="$filter"
                :branches="$branches"
                :show-branch="$is_super_admin"
                :fields="$filterFields"
                :tab="$tab"
                :date-picker="in_array($tab, ['requests', 'prescribed'])"
                :date-picker-label="$tab === 'prescribed' ? 'Prescription Date' : 'Request Date'"
                :show-dates="!$isInventoryTab"
                :print="true"
                :export="route('app.reports.export', array_merge(['report' => $reportKey], request()->query()))"
            />
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>

<style>
    .report-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        white-space: nowrap;
        border-bottom: 1px solid #e5e7eb;
        scrollbar-width: thin;
    }

    .report-tabs .nav-link {
        color: #697a8d;
        border: 0;
        border-bottom: 2px solid transparent;
        border-radius: 0;
        padding: 12px 16px;
        font-weight: 500;
    }

    .report-tabs .nav-link:hover {
        color: #198754;
    }

    .report-tabs .nav-link.active {
        color: #198754;
        background: transparent;
        border-bottom: 2px solid #198754;
        font-weight: 600;
    }

    .report-tabs-wrapper {
        overflow: hidden;
    }
</style>
@endsection
