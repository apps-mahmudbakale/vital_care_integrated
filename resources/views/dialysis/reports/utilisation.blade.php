@extends('layouts.app')

@section('title', 'Dialysis Utilisation')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="py-3 mb-0">
        <span class="text-muted fw-light">Dialysis / Reports /</span> Utilisation
    </h4>
    <a href="{{ route('app.dialysis.reports.register') }}" class="btn btn-label-secondary">
        <i class="ti tabler-arrow-left me-1"></i> Register
    </a>
</div>

<div class="card mb-6">
    <div class="card-body">
        <form method="GET" action="{{ route('app.dialysis.reports.utilisation') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button class="btn btn-primary"><i class="ti tabler-search me-1"></i> Filter</button>
                <a href="{{ route('app.dialysis.reports.utilisation') }}" class="btn btn-label-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-4 mb-6">
    <div class="col-md-3">
        <div class="card card-body">
            <p class="text-uppercase text-body-secondary small mb-1">Sessions</p>
            <h3 class="mb-0">{{ $stats['sessions'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body">
            <p class="text-uppercase text-body-secondary small mb-1">Completed</p>
            <h3 class="mb-0 text-success">{{ $stats['completed'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body">
            <p class="text-uppercase text-body-secondary small mb-1">Cancelled</p>
            <h3 class="mb-0 text-danger">{{ $stats['cancelled'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body">
            <p class="text-uppercase text-body-secondary small mb-1">Treatment hours</p>
            <h3 class="mb-0">{{ $stats['hours'] }}</h3>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title mb-0">By Station</h5></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Station</th><th class="text-end">Sessions</th><th class="text-end">Hours</th></tr></thead>
                    <tbody>
                        @forelse($stats['byStation'] as $name => $row)
                        <tr><td>{{ $name }}</td><td class="text-end">{{ $row['sessions'] }}</td><td class="text-end">{{ $row['hours'] }}</td></tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No sessions in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title mb-0">By Machine</h5></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Machine</th><th class="text-end">Sessions</th><th class="text-end">Hours</th></tr></thead>
                    <tbody>
                        @forelse($stats['byMachine'] as $name => $row)
                        <tr><td>{{ $name }}</td><td class="text-end">{{ $row['sessions'] }}</td><td class="text-end">{{ $row['hours'] }}</td></tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No sessions in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><h5 class="card-title mb-0">Outcomes</h5></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Outcome</th><th class="text-end">Sessions</th></tr></thead>
                    <tbody>
                        @forelse($stats['outcomes'] as $label => $count)
                        <tr><td>{{ $label }}</td><td class="text-end">{{ $count }}</td></tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted py-4">No sessions in this range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
