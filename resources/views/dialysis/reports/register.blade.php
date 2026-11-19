@extends('layouts.app')

@section('title', 'Dialysis Register')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="py-3 mb-0">
        <span class="text-muted fw-light">Dialysis / Reports /</span> Register
    </h4>
    <div class="d-flex gap-2">
        <a href="{{ route('app.dialysis.reports.utilisation', request()->query()) }}" class="btn btn-label-secondary">
            <i class="ti tabler-chart-bar me-1"></i> Utilisation
        </a>
        <a href="{{ route('app.dialysis.reports.register.export', request()->query()) }}" class="btn btn-primary">
            <i class="ti tabler-download me-1"></i> Export CSV
        </a>
    </div>
</div>

<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="{{ route('app.dialysis.reports.register') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">From</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label">To</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Station</label>
                <select name="station_id" class="form-select">
                    <option value="">All stations</option>
                    @foreach($stations as $station)
                    <option value="{{ $station->id }}" {{ (string) $filters['station_id'] === (string) $station->id ? 'selected' : '' }}>{{ $station->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Machine</label>
                <select name="machine_id" class="form-select">
                    <option value="">All machines</option>
                    @foreach($machines as $machine)
                    <option value="{{ $machine->id }}" {{ (string) $filters['machine_id'] === (string) $machine->id ? 'selected' : '' }}>{{ $machine->serial_no }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary"><i class="ti tabler-search me-1"></i> Filter</button>
                <a href="{{ route('app.dialysis.reports.register') }}" class="btn btn-label-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Sessions <span class="badge bg-label-secondary">{{ $rows->count() }}</span></h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Session No</th><th>Patient</th><th>Date</th><th>Slot</th><th>Station</th>
                        <th>Machine</th><th>Status</th><th>Outcome</th><th>Bill</th><th class="text-end">Amount (₦)</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('app.dialysis.show', $row['id']) }}">{{ $row['session_no'] }}</a></td>
                        <td>{{ $row['patient'] }}<br><small class="text-muted">{{ $row['hospital_no'] }}</small></td>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['schedule'] }}</td>
                        <td>{{ $row['station'] }}</td>
                        <td>{{ $row['machine'] }}</td>
                        <td><span class="badge bg-label-secondary">{{ $row['status'] }}</span></td>
                        <td>{{ $row['outcome'] }}</td>
                        <td>{{ $row['bill_ref'] }}<br><small class="text-muted">{{ $row['bill_status'] }}</small></td>
                        <td class="text-end">{{ $row['amount'] }}</td>
                        <td>
                            <a href="{{ route('app.dialysis.reports.summary', $row['id']) }}" class="btn btn-sm btn-icon btn-label-info" title="Summary / print">
                                <i class="ti tabler-file-text"></i>
                            </a>
                            <a href="{{ route('app.dialysis.reports.export', $row['id']) }}" class="btn btn-sm btn-icon btn-label-primary" title="Export XLSX">
                                <i class="ti tabler-download"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">No sessions match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
