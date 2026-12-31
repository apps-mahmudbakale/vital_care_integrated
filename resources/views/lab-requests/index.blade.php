@extends('layouts.app')

@section('title', 'Laboratory Requests Management')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="mb-0"><span class="text-muted fw-light">Laboratory /</span> Requests</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('app.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Laboratory</li>
            </ol>
        </nav>
    </div>
    <livewire:lab-requests />
</div>
@endsection
