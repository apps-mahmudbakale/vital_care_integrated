@extends('layouts.app')

@section('title', 'Dental Records')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Dental Records</h4>
            <a href="{{ route('app.dental.create') }}" class="btn btn-primary">
                <i class="ti tabler-plus me-2"></i>New Record
            </a>
        </div>

        <livewire:dental-records />
    </div>
@endsection
