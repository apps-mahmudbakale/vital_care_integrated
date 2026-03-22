@extends('layouts.app')

@section('title', 'Select Branch')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="text-center mb-6">
                <h4 class="mb-2">Select Your Branch</h4>
                <p class="text-muted">Choose the branch you want to work in for this session.</p>
            </div>

            @if(session('active_branch_id'))
            <div class="alert alert-info mb-4">
                <i class="ti tabler-info-circle me-2"></i>
                You are switching branches. Your current session will be updated.
            </div>
            @endif

            <form action="{{ route('app.select-branch.store') }}" method="POST">
                @csrf
                <div class="d-flex flex-column gap-3">
                    @foreach($branches as $branch)
                    <label class="card border-2 {{ session('active_branch_id') == $branch->id ? 'border-primary' : 'border-light' }} p-4" style="cursor: pointer; transition: all 0.3s ease;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="radio" name="branch_id" value="{{ $branch->id }}" id="branch{{ $branch->id }}" {{ session('active_branch_id') == $branch->id ? 'checked' : '' }} style="width: 24px; height: 24px; cursor: pointer;">
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1 fw-semibold">{{ $branch->name }}</h6>
                                @if($branch->address)
                                <small class="text-muted d-block">
                                    <i class="ti tabler-map-pin me-1"></i>{{ Str::limit($branch->address, 50) }}
                                </small>
                                @endif
                                <small class="text-muted d-block mt-1">{{ $branch->code }}</small>
                            </div>
                            @if(session('active_branch_id') == $branch->id)
                            <div class="ms-auto">
                                <span class="badge bg-primary">Active</span>
                            </div>
                            @endif
                        </div>
                    </label>
                    @endforeach
                </div>

                <div class="mt-6 text-center">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="ti tabler-check me-2"></i>Continue
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .card {
        transition: all 0.3s ease;
    }
    
    .card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }
    
    .card.border-primary {
        background-color: rgba(99, 102, 241, 0.02);
    }
    
    .form-check-input:checked {
        background-color: #6366f1;
        border-color: #6366f1;
    }
    
    .form-check-input:focus {
        border-color: #6366f1;
        box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.25);
    }
</style>
@endsection
