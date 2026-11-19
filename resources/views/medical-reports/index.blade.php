@extends('layouts.app')

@section('title', 'Medical Reports')

@section('content')
<div class="d-flex justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Medical Reports</h4>
        <p class="text-muted mb-0 small">Request, document, approve and print patient medical reports.</p>
    </div>
    @can('read-settings')
    <a href="{{ route('app.medical-reports.settings') }}" class="btn btn-label-secondary">
        <i class="ti tabler-settings me-1"></i> Report Categories
    </a>
    @endcan
</div>

<livewire:medical-reports.request-list />
@endsection
