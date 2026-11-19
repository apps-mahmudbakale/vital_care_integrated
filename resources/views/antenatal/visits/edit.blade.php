@extends('layouts.app')

@section('title', 'Edit Antenatal Visit')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Visit #{{ $visit->visit_no }}
        </h4>
    </div>

    <livewire:antenatal.visit-wizard :enrollment="$enrollment" :visit="$visit" />
</div>
@endsection
