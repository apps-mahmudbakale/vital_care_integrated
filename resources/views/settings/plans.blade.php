
@extends('layouts.app')

@section('title', 'Insurance / Billing Plans')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    {{-- Page heading --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h4 class="mb-1">Insurance / Billing Plans</h4>
            <p class="text-muted mb-0">Manage HMO plans and groups.</p>
        </div>
    </div>

    {{-- Main navigation --}}
    <div class="billing-nav-wrapper mb-4">
        <ul class="nav nav-tabs billing-tabs" id="billingTabs" role="tablist">

            @php
                $tabs = [
                    'hmo-plans' => 'HMO Plans',
                    'hmo-group' => 'HMO Groups',
                ];
            @endphp

            @foreach($tabs as $key => $label)
                <li class="nav-item" role="presentation">
                    <button
                        class="nav-link {{ $loop->first ? 'active' : '' }}"
                        id="{{ $key }}-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#{{ $key }}"
                        type="button"
                        role="tab"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $label }}
                    </button>
                </li>
            @endforeach

        </ul>
    </div>

    {{-- Tab contents --}}
    <div class="tab-content" id="billingTabContent">

        {{-- HMO PLANS --}}
        <div class="tab-pane fade show active" id="hmo-plans" role="tabpanel">

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                     <h5 class="mb-0">HMO Plans</h5>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#global-modal"
                       data-url="{{ route('app.settings.plan.form') }}">
                        <i class="ti tabler-plus me-1"></i> New
                    </button>
                </div>
                 <div class="table-responsive" id="creditorsTableContainer">
                     <table class="table table-hover align-middle mb-0">
                         <thead class="table-light">
                             <tr>
                                 <th>Name</th>
                                 <th>Group</th>
                                 <th>Type</th>
                                 <th class="text-center">Services</th>
                                 <th class="text-end" width="60">*</th>
                             </tr>
                         </thead>
                         <tbody>
                            @forelse($plans as $plan)
                                <tr>
                                    <td>
                                        <span class="fw-semibold">{{ $plan->name }}</span>
                                        @if($plan->code)
                                            <code class="ms-1 small text-muted">{{ $plan->code }}</code>
                                        @endif
                                        @if($plan->is_default)
                                            <span class="badge bg-label-primary ms-1">Default</span>
                                        @endif
                                    </td>
                                    <td>{{ $plan->hmoGroup?->name ?? '—' }}</td>
                                    <td>
                                        @if($plan->is_insurance)
                                            <span class="badge bg-label-info">Insurance</span>
                                        @else
                                            <span class="badge bg-label-secondary">Private</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-label-primary">{{ $plan->service_item_costs_count }}</span>
                                    </td>
                                    <td class="text-end p-0">
                                        <div class="dropdown">
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-outline-secondary border-0"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false">
                                                <i class="ti tabler-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item plan-services-btn"
                                                       href="{{ route('app.config.plan-services.index', ['plan_id' => $plan->id]) }}">
                                                        <i class="ti tabler-list-details me-2"></i> Services
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="#"
                                                       data-plan-id="{{ $plan->id }}"
                                                       data-plan-name="{{ $plan->name }}"
                                                       data-export-url="{{ route('app.config.plan-services.export', ['plan' => $plan->id, 'format' => 'xlsx']) }}">
                                                        <i class="ti tabler-file-spreadsheet me-2"></i> Export Services
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item import-plan-btn" href="#"
                                                       data-plan-id="{{ $plan->id }}"
                                                       data-import-url="{{ route('app.config.plan-services.import', ['plan' => $plan->id]) }}">
                                                        <i class="ti tabler-upload me-2"></i> Import Services
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item copy-plan-btn" href="#"
                                                       data-plan-id="{{ $plan->id }}"
                                                       data-plan-name="{{ $plan->name }}"
                                                       data-copy-url="{{ route('app.settings.plans.copy', $plan->id) }}">
                                                        <i class="ti tabler-copy me-2"></i> Copy Services to…
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item edit-plan-btn" href="#"
                                                       data-plan-id="{{ $plan->id }}"
                                                       data-plan-name="{{ $plan->name }}"
                                                       data-plan-code="{{ $plan->code }}"
                                                       data-plan-group="{{ $plan->hmo_id }}"
                                                       data-plan-is-insurance="{{ $plan->is_insurance ? '1' : '0' }}"
                                                       data-plan-is-default="{{ $plan->is_default ? '1' : '0' }}"
                                                       data-plan-coverage-limit="{{ $plan->coverage_limit }}"
                                                       data-edit-url="{{ route('app.settings.plans.update', $plan->id) }}">
                                                        <i class="ti tabler-edit me-2"></i> Edit
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item text-danger delete-plan-btn" href="#"
                                                       data-plan-id="{{ $plan->id }}"
                                                       data-plan-name="{{ $plan->name }}"
                                                       data-delete-url="{{ route('app.settings.plans.destroy', $plan->id) }}">
                                                        <i class="ti tabler-trash me-2"></i> Delete
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        No plans yet. Click <strong>New</strong> to create one.
                                    </td>
                                </tr>
                            @endforelse
                         </tbody>
                     </table>
                 </div>
            </div>
        </div>

        {{-- HMO Groups --}}
        <div class="tab-pane fade" id="hmo-group" role="tabpanel">

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                     <h5 class="mb-0">HMO Groups</h5>
                    <button class="btn btn-primary btn-sm" id="newGroupBtn">
                        <i class="ti tabler-plus me-1"></i> New
                    </button>
                </div>
            <div class="table-responsive" id="creditorsTableContainer">
                 <table class="table table-hover align-middle mb-0">
                     <thead class="table-light">
                         <tr>
                             <th>Name</th>
                             <th>Phone</th>
                             <th>Email</th>
                             <th>Plans</th>
                             <th class="text-end" width="60">*</th>
                         </tr>
                     </thead>
                     <tbody>
                         @forelse($groups as $group)
                         <tr>
                             <td><span class="fw-semibold">{{ $group->name }}</span></td>
                             <td>{{ $group->phone ?? '—' }}</td>
                             <td>{{ $group->email ?? '—' }}</td>
                             <td>
                                 <span class="badge bg-label-secondary">
                                     {{ $group->plans->count() }}
                                 </span>
                             </td>
                             <td class="text-end p-0">
                                 <div class="dropdown">
                                     <button type="button"
                                             class="btn btn-sm btn-icon btn-outline-secondary border-0"
                                             data-bs-toggle="dropdown"
                                             aria-expanded="false">
                                         <i class="ti tabler-dots-vertical"></i>
                                     </button>
                                     <ul class="dropdown-menu dropdown-menu-end">
                                         <li>
                                             <a class="dropdown-item edit-group-btn" href="#"
                                                data-group-id="{{ $group->id }}"
                                                data-group-name="{{ $group->name }}"
                                                data-group-phone="{{ $group->phone }}"
                                                data-group-email="{{ $group->email }}"
                                                data-group-address="{{ $group->address }}"
                                                data-edit-url="{{ route('app.settings.hmo-groups.update', $group->id) }}">
                                                 <i class="ti tabler-edit me-2"></i> Edit
                                             </a>
                                         </li>
                                         <li>
                                             <a class="dropdown-item text-danger delete-group-btn" href="#"
                                                data-group-id="{{ $group->id }}"
                                                data-group-name="{{ $group->name }}"
                                                data-delete-url="{{ route('app.settings.hmo-groups.destroy', $group->id) }}">
                                                 <i class="ti tabler-trash me-2"></i> Delete
                                             </a>
                                         </li>
                                     </ul>
                                 </div>
                             </td>
                         </tr>
                         @empty
                         <tr>
                             <td colspan="5" class="text-center py-5 text-muted">
                                 No groups yet. Click <strong>New</strong> to create one.
                             </td>
                         </tr>
                         @endforelse
                     </tbody>
                 </table>
            </div>
        </div>

    </div>
</div>
<style>
 #billingTabContent {
       padding: 0.1rem !important;
 }
</style>
@endsection
