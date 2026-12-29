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

    <div class="card">
        <div class="card-body">
            @php
                $sections = collect($group_plans ?? [])->groupBy('hmo_name');
            @endphp

            @forelse($sections as $hmoName => $plans)
                <div class="enrollee-group mb-3">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th colspan="3" class="text-uppercase">{{ $hmoName }}</th>
                                <th class="text-end text-muted text-capitalize">Insurance Group</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="p-0">
                                    <table class="table table-sm table-bordered table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>PLAN</th>
                                                <th class="text-end" style="width: 8%">Enrollees</th>
                                                <th class="text-end" style="width: 8%">Dependents</th>
                                                <th class="text-end" style="width: 8%">*</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($plans as $plan)
                                                <tr>
                                                    <td>{{ $plan->plan_name }} ({{ $hmoName }})</td>
                                                    <td class="text-end">{{ number_format((int) $plan->enrollees) }}</td>
                                                    <td class="text-end">{{ number_format((int) $plan->dependents) }}</td>
                                                    <td class="text-end">
                                                        <a class="text-nowrap" href="#"
                                                           data-bs-toggle="modal"
                                                           data-bs-target="#global-modal"
                                                           data-size="xl"
                                                           data-url="{{ route('app.reports.billing.enrollees.modal', $plan->plan_id) }}">View Enrollees</a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="text-muted mb-0">No HMO groups with enrollees found.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
