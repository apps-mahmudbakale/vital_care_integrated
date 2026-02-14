@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="card h-100" style="min-height: 800px;">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Radiology Test Viewer (Internal)</h5>
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">
                <i class="ti tabler-arrow-left me-1"></i> Back
            </a>
        </div>
        <div class="card-body p-0">
            @php
                $studyUID = request('StudyInstanceUIDs', '2.16.840.1.114362.1.11972228.22789312658.616067305.306.2');
                // Assuming the OHIF build is in public/viewer
                $viewerPath = asset('viewer/index.html'); 
                $viewerUrl = $viewerPath . '?StudyInstanceUIDs=' . $studyUID;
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
