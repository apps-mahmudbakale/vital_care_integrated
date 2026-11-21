@extends('layouts.app')

@section('title', 'Dialysis Maintenance')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="py-3 mb-0">
        <span class="text-muted fw-light">Dialysis /</span> Machine Maintenance
    </h4>
    <div class="d-flex gap-2">
        <a href="{{ route('app.dialysis.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Sessions
        </a>
        <a href="{{ route('app.dialysis.reports.register') }}" class="btn btn-label-secondary">
            <i class="ti tabler-report me-1"></i> Reports
        </a>
    </div>
</div>

<div class="nav-align-top nav-tabs-shadow mb-6">
    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#dm-malfunctions" type="button" role="tab">
                <i class="ti tabler-alert-triangle me-1"></i> Malfunction Reports
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#dm-disinfection" type="button" role="tab">
                <i class="ti tabler-spray-can me-1"></i> Disinfection Logs
            </button>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="dm-malfunctions" role="tabpanel">
            <livewire:dialysis.malfunction-reports />
        </div>
        <div class="tab-pane fade" id="dm-disinfection" role="tabpanel">
            <livewire:dialysis.disinfection-logs />
        </div>
    </div>
</div>
@endsection
