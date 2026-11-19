@extends('layouts.app')

@section('title', 'ANC Register')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal / Reports /</span> ANC Register
        </h4>
        <a href="{{ route('app.antenatal.reports.export-register', request()->query()) }}" class="btn btn-success">
            <i class="ti tabler-file-type-csv me-1"></i> Export CSV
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
                <div class="col-md-3">
                    <label class="form-label">Package</label>
                    <select name="package_id" class="form-select">
                        <option value="">All packages</option>
                        @foreach($packages as $package)
                            <option value="{{ $package->id }}" @selected((string) $filters['package_id'] === (string) $package->id)>{{ $package->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" @selected($filters['status'] === 'all')>All</option>
                        <option value="1" @selected($filters['status'] === '1')>Active</option>
                        <option value="0" @selected($filters['status'] === '0')>Completed</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="ti tabler-filter me-1"></i> Filter</button>
                    <a href="{{ route('app.antenatal.reports.register') }}" class="btn btn-label-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Antenatal Register ({{ $rows->count() }})</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead>
                        <tr>
                            <th>Enrollment</th><th>Patient</th><th>Enrolled</th><th>LMP</th><th>EDD</th>
                            <th>GA</th><th>Package</th><th>Status</th><th>Payment</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td><small>{{ $row['enrollment_no'] }}</small></td>
                                <td>{{ $row['patient'] }}<br><small class="text-muted">{{ $row['hospital_no'] }}</small></td>
                                <td>{{ $row['enrolled_at'] }}</td>
                                <td>{{ $row['lmp'] ?? '—' }}</td>
                                <td>{{ $row['edd'] ?? '—' }}</td>
                                <td>{{ $row['gestational_age'] }}</td>
                                <td>{{ $row['package'] }}</td>
                                <td><span class="badge {{ $row['status'] === 'Active' ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $row['status'] }}</span></td>
                                <td><span class="badge {{ $row['payment_state'] === 'Paid' ? 'bg-label-success' : 'bg-label-danger' }}">{{ $row['payment_state'] }}</span></td>
                                <td>
                                    <a href="{{ route('app.antenatal.reports.reconcile', $row['id']) }}" class="btn btn-sm btn-icon btn-label-info" title="Reconcile">
                                        <i class="ti tabler-transfer"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4">No enrollments match the selected filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
