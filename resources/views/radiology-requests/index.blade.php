@extends('layouts.app')

@section('title', 'Radiology Requests Management')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="mb-0"><span class="text-muted fw-light">Radiology /</span> Requests</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('app.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Radiology</li>
            </ol>
        </nav>
    </div>
    <livewire:radiology-requests />
</div>
@endsection
