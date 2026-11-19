@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Insurance Enrollees</h4>
            <p class="text-muted mb-0">Current roster of patients enrolled on an HMO plan</p>
        </div>
        <a href="{{ route('app.reports.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back
        </a>
    </div>

    <x-reports.financial-tabs active="billing.enrollees" />

    <x-reports.filter-bar
        :action="route('app.reports.billing.enrollees')"
        :filter="$filter"
        :branches="$branches"
        :show-branch="$is_super_admin"
        :fields="$filterFields"
        :show-dates="false"
        :print="true"
        :export="route('app.reports.export', array_merge(['report' => 'billing.enrollees'], request()->query()))"
    />

    <div class="row g-4 mb-4">
        <x-reports.summary-card label="Total Enrollees" :value="number_format($total_enrollees)" icon="tabler-shield-check" color="primary" col="col-md-4" />
        <x-reports.summary-card label="Primary Members" :value="number_format($primary_count)" icon="tabler-user" color="success" col="col-md-4" />
        <x-reports.summary-card label="Dependents" :value="number_format($dependent_count)" icon="tabler-users" color="info" col="col-md-4" />
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Enrollees by HMO and Plan</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>HMO</th><th>Plan</th><th class="text-end">Enrollees</th></tr></thead>
                    <tbody>
                        @forelse($groups as $group)
                        <tr>
                            <td>{{ $group->hmo_name ?: 'Unspecified' }}</td>
                            <td>{{ $group->plan_name ?: 'Unspecified' }}</td>
                            <td class="text-end">{{ $group->count }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No enrollees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Enrollee Register</h5>
            <span class="badge bg-label-primary">{{ $rows->total() }} records</span>
        </div>
        <x-reports.report-table :columns="$columns" :rows="$rows" />
    </div>
</div>
@endsection
