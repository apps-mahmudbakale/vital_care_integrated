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

    <div class="mb-4">
        <h5 class="mb-3">Enrollees by HMO Group</h5>
        <div class="row g-3">
            @forelse($hmo_groups as $group)
            <div class="col-md-4 col-lg-3">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="card-title mb-0">{{ $group->name ?: 'Unspecified' }}</h6>
                            <span class="badge bg-label-primary">{{ $group->count }}</span>
                        </div>
                        <div class="mt-auto">
                            <a href="{{ route('app.reports.billing.enrollees', array_merge(request()->query(), ['hmo_group_id' => $group->id])) }}"
                               class="btn btn-sm btn-label-primary">
                                <i class="ti tabler-eye me-1"></i> View Enrollees
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="text-center text-muted py-4">No enrollees found.</div>
            </div>
            @endforelse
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
