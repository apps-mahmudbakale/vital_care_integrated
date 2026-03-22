@extends('layouts.app')
@section('title', 'Edit Branch')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Edit Branch — {{ $branch->name }}</h5>
                    <a href="{{ route('app.settings.branches.index') }}" class="btn btn-label-secondary btn-sm">Back</a>
                </div>
                <div class="card-body">
                    <form action="{{ route('app.settings.branches.update', $branch) }}" method="POST">
                        @csrf @method('PUT')
                        @include('settings.branches._form')
                        <button type="submit" class="btn btn-primary">Update Branch</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
