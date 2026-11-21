@extends('layouts.app')

@section('title', 'Antenatal Enrollments')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Enrollments
        </h4>
        <div class="d-flex gap-2">
            @can('read-antenatal')
                <a href="{{ route('app.antenatal.reports.register') }}" class="btn btn-label-info">
                    <i class="ti tabler-report-medical me-1"></i> ANC Register
                </a>
                <a href="{{ route('app.antenatal.reports.visits') }}" class="btn btn-label-secondary">
                    <i class="ti tabler-file-spreadsheet me-1"></i> Visit Summary
                </a>
            @endcan
            @can('create-antenatal')
                <a href="{{ route('app.antenatal-enrollments.create') }}" class="btn btn-primary">
                    <i class="ti tabler-plus me-1"></i> New Enrollment
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="card-title mb-0">Antenatal Enrollments</h5>
        </div>
        <div class="card-body">
            <livewire:antenatal.enrollment-list />
        </div>
    </div>
</div>
@endsection
