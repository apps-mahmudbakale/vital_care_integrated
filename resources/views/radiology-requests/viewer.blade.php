@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card h-100" style="min-height: 800px;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">OHIF Radiology Viewer</h5>
                <small class="text-muted">Patient: {{ $radiologyRequest->patient->user->FullName() }} | Test: {{ $radiologyRequest->test->name }}</small>
            </div>
            <a href="{{ route('app.radiology-requests.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ti tabler-arrow-left me-1"></i> Back to Requests
            </a>
        </div>
        <div class="card-body p-0">
            @php
               $viewerUrl = "http://127.0.0.1:8042/ohif/viewer?StudyInstanceUIDs=1.2.392.200036.9107.307.32736.113273626010203078";
            @endphp
            <iframe 
                src="{{ $viewerUrl }}" 
                style="width: 100%; height: calc(100vh - 200px); border: none;"
                allowfullscreen>
            </iframe>
        </div>
    </div>
</div>
@endsection
