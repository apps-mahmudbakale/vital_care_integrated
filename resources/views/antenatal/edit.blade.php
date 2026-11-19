@extends('layouts.app')

@section('title', 'Edit Antenatal Enrollment')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Edit Enrollment
        </h4>
        <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-label-secondary">
            <i class="ti tabler-arrow-left me-1"></i> Back to Profile
        </a>
    </div>

    <livewire:antenatal.enrollment-form :enrollment-id="$enrollment->id" />
</div>
@endsection
