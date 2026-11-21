@extends('layouts.app')

@section('title', 'Antenatal Visits')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Visits
        </h4>
        <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Profile
        </a>
    </div>

    <div class="card">
        <div class="card-body">
            @livewire('antenatal.visit-list', ['enrollment' => $enrollment])
        </div>
    </div>
</div>
@endsection
