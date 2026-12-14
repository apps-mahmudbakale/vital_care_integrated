@extends('layouts.app')

@section('title', 'Insurance / Billing Plans')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0"><span class="text-muted fw-light">Config /</span> Plan Service Pricing</h4>
        <button type="button" class="btn btn-primary" data-global-modal
                data-url="{{ route('app.config.plan-services.create-modal') }}">
            <i class="ti tabler-plus me-1"></i> Add Service
        </button>
    </div>

    <div class="card mb-4">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <span class="badge bg-label-primary fs-6 px-3 py-2">{{ $selectedPlan->name }}</span>
            <div class="ms-auto d-flex gap-2">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="ti tabler-download me-1"></i> Export
                    </button>
                    <ul class="dropdown-menu">
                        @foreach(['xlsx' => 'file-spreadsheet', 'csv' => 'file-text'] as $format => $icon)
                            <li>
                                <a class="dropdown-item" href="{{ route('app.config.plan-services.export', ['plan' => $selectedPlan->id, 'format' => $format]) }}">
                                    <i class="ti tabler-{{ $icon }} me-2"></i> Export {{ strtoupper($format) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <form method="POST" action="{{ route('app.config.plan-services.load-all') }}"
                      onsubmit="return confirm('Load ALL catalog services onto {{ $selectedPlan->name }} using default prices? Existing prices will not be overwritten.');">
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                    <button class="btn btn-sm btn-outline-success" type="submit">
                        <i class="ti tabler-stack-2 me-1"></i> Load All Services
                    </button>
                </form>
                <button class="btn btn-sm btn-outline-primary" id="importBtn" type="button">
                    <i class="ti tabler-upload me-1"></i> Import
                </button>
                <input type="file" id="importFile" accept=".xlsx,.csv,.xls" class="d-none">
            </div>
        </div>
    </div>

    <div class="modal fade" id="importResultModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Result</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="importResultBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @foreach($categories as $catKey => $catLabel)
        <div class="card mb-4 category-card" id="pane-{{ $catKey }}"
             data-url="{{ route('app.config.plan-services.table', ['category' => $catKey, 'plan_id' => $selectedPlan->id]) }}">
            @include('settings.plans.category-table', ['category' => $catKey, 'items' => $tables[$catKey]])
        </div>
    @endforeach
</div>
@endsection


