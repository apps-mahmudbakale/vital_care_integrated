@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">FMC Kumo Data Migration</h4>
            <p class="text-muted mb-0">Historical data migration from PostgreSQL source into the isolated MySQL target</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success"><pre class="mb-0" style="white-space:pre-wrap">{{ session('success') }}</pre></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger"><pre class="mb-0" style="white-space:pre-wrap">{{ session('error') }}</pre></div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Source database (PostgreSQL)</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <tbody>
                            @foreach ($sourceStats as $label => $count)
                                <tr><td>{{ $label }}</td><td class="text-end">{{ $count ?? '—' }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Migration target (MySQL)</h5>
                    <small class="text-muted">{{ $targetDb }}</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <tbody>
                            @foreach ($targetStats as $label => $count)
                                <tr><td>{{ $label }}</td><td class="text-end">{{ $count ?? '—' }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Patient matching</h5></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Created</span><span class="badge bg-label-success">{{ $patientMapping['created'] ?? 0 }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Matched existing</span><span class="badge bg-label-info">{{ $patientMapping['matched'] ?? 0 }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Awaiting review</span><span class="badge bg-label-warning">{{ $patientMapping['review'] ?? 0 }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Totals</h5></div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between"><span>Processed</span><strong>{{ number_format($totals['processed']) }}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Successful</span><strong class="text-success">{{ number_format($totals['success']) }}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Skipped</span><strong>{{ number_format($totals['skipped']) }}</strong></li>
                        <li class="list-group-item d-flex justify-content-between"><span>Failed</span><strong class="text-danger">{{ number_format($totals['failed']) }}</strong></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Migration controls</h5></div>
                <div class="card-body">
                    <p class="text-muted small mb-2">Modules are idempotent and resumable. Large modules may exceed the web timeout — re-run until the batch completes, or use <code>php artisan fmc:migrate {module}</code>.</p>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($modules as $module)
                            <form method="POST" action="{{ route('app.migration.run', $module) }}" onsubmit="return confirm('Run migration module [{{ $module }}]?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-label-primary">{{ $module }}</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">Batch history</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>#</th><th>Module</th><th>Status</th><th>Total</th><th>OK</th><th>Skip</th><th>Fail</th><th>Started</th></tr></thead>
                            <tbody>
                            @forelse ($batches as $b)
                                <tr>
                                    <td>{{ $b->id }}</td>
                                    <td>{{ $b->module }}</td>
                                    <td><span class="badge bg-label-{{ $b->status === 'completed' ? 'success' : ($b->status === 'failed' ? 'danger' : 'warning') }}">{{ $b->status }}</span></td>
                                    <td>{{ number_format($b->total_records) }}</td>
                                    <td>{{ number_format($b->successful_records) }}</td>
                                    <td>{{ number_format($b->skipped_records) }}</td>
                                    <td>{{ number_format($b->failed_records) }}</td>
                                    <td class="text-nowrap">{{ optional($b->started_at)->format('Y-m-d H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-4">No batches yet</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent errors</h5>
                    <span class="badge bg-label-danger">{{ $errorCount }} total</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height:480px;overflow:auto">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Module</th><th>Source</th><th>Message</th></tr></thead>
                            <tbody>
                            @forelse ($errors as $e)
                                <tr>
                                    <td>{{ $e->module }}</td>
                                    <td class="text-nowrap">{{ $e->source_table }}#{{ $e->source_record_id }}</td>
                                    <td class="small text-muted">{{ \Illuminate\Support\Str::limit($e->message, 120) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">No errors</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
