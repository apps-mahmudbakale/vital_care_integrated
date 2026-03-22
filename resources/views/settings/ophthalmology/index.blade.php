@extends('layouts.app')

@section('title', 'Ophthalmology Settings')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Settings /</span> Ophthalmology</h4>
            <a href="{{ route('app.settings.index') }}" class="btn btn-secondary">
                <i class="ti tabler-arrow-left me-2"></i>Back
            </a>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Ophthalmology Procedures</h5>
                    </div>
                    <div class="card-body">
                        <livewire:settings.ophthalmology-procedures-manager />
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
