@extends('layouts.app')

@section('title', 'Medical Report Categories')

@section('content')
<div class="d-flex justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="mb-1">Medical Report Categories</h4>
        <p class="text-muted mb-0 small">Catalog of requestable reports and their charges.</p>
    </div>
    <a href="{{ route('app.medical-reports.index') }}" class="btn btn-label-secondary">Back to requests</a>
</div>

<livewire:settings.medical-report-categories />
@endsection
