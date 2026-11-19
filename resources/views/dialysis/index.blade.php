@extends('layouts.app')

@section('title', 'Dialysis')

@section('content')
@can('read-dialysis')
<div class="d-flex justify-content-end gap-2 mb-4">
    <a href="{{ route('app.dialysis.reports.register') }}" class="btn btn-label-secondary">
        <i class="ti tabler-report me-1"></i> Register & Reports
    </a>
    <a href="{{ route('app.dialysis.maintenance') }}" class="btn btn-label-secondary">
        <i class="ti tabler-settings me-1"></i> Machine Maintenance
    </a>
</div>
@endcan

<livewire:dialysis.session-list />
@endsection
