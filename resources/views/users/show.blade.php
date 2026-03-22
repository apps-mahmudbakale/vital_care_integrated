@extends('layouts.app')

@section('title', 'User Profile')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4"><span class="text-muted fw-light">Users /</span> {{ $user->FullName() }}</h4>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">User Details</h5>
                    <a href="{{ route('app.users.edit', $user->id) }}" class="btn btn-sm btn-primary">
                        <i class="ti tabler-edit me-1"></i> Edit
                    </a>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="d-flex align-items-center mb-3">
                            <i class="ti tabler-user me-2 text-muted"></i>
                            <span class="fw-medium me-2">Name:</span> {{ $user->FullName() }}
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="ti tabler-mail me-2 text-muted"></i>
                            <span class="fw-medium me-2">Email:</span> {{ $user->email }}
                        </li>
                        <li class="d-flex align-items-center mb-3">
                            <i class="ti tabler-phone me-2 text-muted"></i>
                            <span class="fw-medium me-2">Phone:</span> {{ $user->phone ?? '—' }}
                        </li>
                        <li class="d-flex align-items-start mb-3">
                            <i class="ti tabler-shield me-2 text-muted mt-1"></i>
                            <span class="fw-medium me-2">Roles:</span>
                            <span>
                                @forelse($user->roles as $role)
                                    <span class="badge bg-label-primary me-1">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted">None</span>
                                @endforelse
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Branch Assignments</h5>
                </div>
                <div class="card-body">
                    @forelse($user->branches as $branch)
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar me-3">
                            <span class="avatar-initial rounded bg-label-info">
                                <i class="ti tabler-building-hospital"></i>
                            </span>
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $branch->name }}</div>
                            <small class="text-muted">{{ $branch->code }}</small>
                        </div>
                        @if(!$branch->is_active)
                        <span class="badge bg-label-danger ms-auto">Inactive</span>
                        @endif
                    </div>
                    @empty
                    <p class="text-muted mb-0">No branches assigned.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
