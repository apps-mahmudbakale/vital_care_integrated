@extends('layouts.app')

@section('title', 'Dialysis Settings')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="py-3 mb-0">
        <span class="text-muted fw-light">Settings /</span> Dialysis
    </h4>
    <a href="{{ route('app.settings.index') }}" class="btn btn-label-secondary">
        <i class="ti tabler-arrow-left me-1"></i> Back to Settings
    </a>
</div>

<livewire:settings.dialysis-manager />

<div class="mt-6">
    <livewire:settings.dialysis-operations-manager />
</div>
@endsection
