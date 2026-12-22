@extends('layouts.app')

@section('title', 'Edit Ophthalmology Record')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="py-3 mb-0"><span class="text-muted fw-light">Clinical /</span> Edit Ophthalmology Record</h4>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Edit Ophthalmology Record — {{ $ophthalmology->patient->user->FullName() }}</h5>
                    </div>
                    <div class="card-body">
                        @include('ophthalmology._form')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
