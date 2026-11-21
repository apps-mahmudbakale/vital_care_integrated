@extends('layouts.app')

@section('title', 'Antenatal Settings')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Settings /</span> Antenatal
        </h4>
        <a href="{{ route('app.settings.index') }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Settings
        </a>
    </div>

    @php
        $antenatalSettings = \App\Services\BranchSettingsService::resolve(session('active_branch_id'));
    @endphp

    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-1">Antenatal module</h6>
                <span class="text-muted">
                    Status:
                    @if($antenatalSettings->show_antenatal)
                        <span class="badge bg-label-success">Enabled</span>
                    @else
                        <span class="badge bg-label-secondary">Disabled</span>
                    @endif
                </span>
            </div>
            <a href="{{ route('app.settings.index') }}#feature-toggles-wrapper" class="btn btn-sm btn-label-primary">
                Manage feature toggle
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <livewire:settings.antenatal.antenatal-service-point-manager />
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Obstetric Options</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted small">
                        Gravida and parity use the Cynox labels below but remain stored as integers,
                        so existing records and reports are unchanged.
                    </p>
                    <h6 class="mt-3">Gravida</h6>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach(\App\Models\AntenatalEnrollment::gravidaOptions() as $value => $label)
                            <span class="badge bg-label-secondary" title="{{ $label }}">{{ $value }} · {{ $label }}</span>
                        @endforeach
                    </div>
                    <h6 class="mt-3">Parity</h6>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach(\App\Models\AntenatalEnrollment::parityOptions() as $value => $label)
                            <span class="badge bg-label-secondary" title="{{ $label }}">{{ $value }} · {{ $label }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-6">
        <div class="col-md-12">
            <livewire:settings.antenatal.antenatal-package-manager />
        </div>
    </div>
</div>
@endsection
