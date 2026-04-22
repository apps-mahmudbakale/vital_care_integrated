@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Radiologists</h1>
        <a href="{{ route('app.radiologists.create') }}" class="btn btn-primary">
            <i class="ti tabler-plus"></i> Add Radiologist
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr style="white-space: nowrap;">
                            <th>Name</th>
                            <th>License Number</th>
                            <th>Specialization</th>
                            <th>Total Reports</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($radiologists as $radiologist)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar avatar-sm me-2">
                                            <span class="avatar-initial rounded-circle bg-label-primary">
                                                {{ substr($radiologist->user->firstname, 0, 1) }}{{ substr($radiologist->user->lastname, 0, 1) }}
                                            </span>
                                        </div>
                                        <div>
                                            <strong>{{ $radiologist->user->firstname }} {{ $radiologist->user->lastname }}</strong>
                                            <br>
                                            <small class="text-muted">{{ $radiologist->user->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $radiologist->license_number ?? 'N/A' }}</td>
                                <td>{{ $radiologist->specialization ?? 'N/A' }}</td>
                                <td>{{ $radiologist->total_reports }}</td>
                                <td>
                                    @if($radiologist->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('app.radiologists.show', $radiologist) }}">
                                                    <i class="ti tabler-eye me-1"></i> View Details
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('app.radiologists.edit', $radiologist) }}">
                                                    <i class="ti tabler-edit me-1"></i> Edit
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <p class="text-muted mb-0">No radiologists found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $radiologists->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
