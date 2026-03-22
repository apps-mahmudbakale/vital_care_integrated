@extends('layouts.app')
@section('title', 'Add Branch')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Add Branch</h5>
                    <a href="{{ route('app.settings.branches.index') }}" class="btn btn-label-secondary btn-sm">Back</a>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.settings.branches.store') }}" method="POST">
                        @csrf
                        @include('settings.branches._form')
                        <button type="submit" class="btn btn-primary">Create Branch</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
