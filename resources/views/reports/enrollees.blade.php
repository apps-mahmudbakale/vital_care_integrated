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

    <div class="card mb-4">
        <div class="card-header"><h5 class="card-title mb-0">Enrollees by HMO Group</h5></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>HMO Group</th>
                        <th class="text-end">Enrollees</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($hmo_groups as $group)
                    <tr>
                        <td>{{ $group->name ?: 'Unspecified' }}</td>
                        <td class="text-end">{{ $group->count }}</td>
                        <td class="text-end">
                            <a href="{{ route('app.reports.billing.enrollees', array_merge(request()->query(), ['hmo_group_id' => $group->id])) }}"
                               class="btn btn-sm btn-label-primary">
                                <i class="ti tabler-eye me-1"></i> View Enrollees
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No enrollees found.</td></tr>
                    @endforelse
                </tbody>
            </table>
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
