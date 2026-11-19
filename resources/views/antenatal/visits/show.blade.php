@extends('layouts.app')

@section('title', 'Antenatal Visit')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="py-3 mb-0">
            <span class="text-muted fw-light">Antenatal /</span> Visit Detail
        </h4>
    </div>

    <livewire:antenatal.visit-detail :visit="$visit" :enrollment="$enrollment" />
</div>
@endsection
