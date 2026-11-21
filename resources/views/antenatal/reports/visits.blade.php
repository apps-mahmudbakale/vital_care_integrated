@extends('layouts.app')

@section('title', 'Antenatal Visit Summary')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal / Reports /</span> Visit Summary
        </h4>
        <a href="{{ route('app.antenatal.reports.export-visits', request()->query()) }}" class="btn btn-primary">
            <i class="ti tabler-file-spreadsheet me-1"></i> Export Excel
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $filters['from'] }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $filters['to'] }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Enrollment</label>
                    <select name="enrollment_id" class="form-select">
                        <option value="">All enrollments</option>
                        @foreach($enrollments as $enrollment)
                            <option value="{{ $enrollment->id }}" @selected((string) $filters['enrollment_id'] === (string) $enrollment->id)>{{ $enrollment->enrollment_no }} — {{ $enrollment->patient?->user?->FullName() ?? 'Unknown' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" @selected($filters['status'] === 'all')>All</option>
                        <option value="completed" @selected($filters['status'] === 'completed')>Completed</option>
                        <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('app.antenatal.reports.visits') }}" class="btn btn-label-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Visits ({{ $rows->count() }})</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Visit</th><th>Patient</th><th>Date</th><th>GA/Findings</th>
                            <th>Investigations</th><th>Prescriptions</th><th>Status</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td><small>{{ $row['visit_no'] }}</small><br><small class="text-muted">{{ $row['enrollment_no'] }}</small></td>
                                <td>{{ $row['patient'] }}<br><small class="text-muted">{{ $row['hospital_no'] }}</small></td>
                                <td>{{ $row['visit_date'] }}</td>
                                <td>
                                    BP {{ $row['blood_pressure'] ?: '—' }}<br>
                                    FHR {{ $row['fetal_heart_rate'] ?: '—' }}<br>
                                    <small>{{ \Illuminate\Support\Str::limit($row['assessment'] ?? '', 60) ?: '—' }}</small>
                                </td>
                                <td><small>{{ \Illuminate\Support\Str::limit($row['investigations'] ?: '—', 80) }}</small></td>
                                <td><small>{{ \Illuminate\Support\Str::limit($row['prescriptions'] ?: '—', 80) }}</small></td>
                                <td><span class="badge {{ $row['status'] === 'completed' ? 'bg-label-success' : 'bg-label-warning' }}">{{ ucfirst($row['status']) }}</span></td>
                                <td>
                                    <a href="{{ route('app.antenatal.reports.print-visit', $row['id']) }}" class="btn btn-sm btn-icon btn-label-secondary" title="Print" target="_blank">
                                        <i class="ti tabler-printer"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No visits match the selected filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
