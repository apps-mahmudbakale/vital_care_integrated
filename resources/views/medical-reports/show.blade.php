@extends('layouts.app')

@section('title', 'Medical Report ' . $report->bill_ref)

@section('content')
<div class="d-flex justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Medical Report</h4>
        <p class="text-muted mb-0 small">
            {{ $report->patient?->user?->FullName() ?? 'Unknown patient' }} &middot; {{ $report->bill_ref }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('app.medical-reports.index') }}" class="btn btn-label-secondary">Back to requests</a>
        @can('read-medical-report')
        <a href="{{ route('app.medical-reports.print', $report) }}" class="btn btn-primary" target="_blank">
            <i class="ti tabler-printer me-1"></i> Print
        </a>
        @endcan
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-3"><strong>Patient</strong><div>{{ $report->patient?->user?->FullName() ?? '—' }}</div></div>
            <div class="col-md-3"><strong>Report</strong><div>{{ $report->catalog?->name ?? '—' }}</div></div>
            <div class="col-md-2"><strong>Status</strong><div>{{ \App\Models\PatientMedicalReport::STATUSES[$report->status] ?? $report->status }}</div></div>
            <div class="col-md-2"><strong>Bill reference</strong><div>{{ $report->bill_ref ?? '—' }}</div></div>
            <div class="col-md-2"><strong>Requested</strong><div>{{ $report->created_at?->format('d M Y H:i') ?? '—' }}</div></div>
        </div>
    </div>
</div>

<livewire:medical-reports.report-detail :report="$report" />
@endsection
